<?php

declare(strict_types=1);

namespace FusionGen\Updates;

use CodeIgniter\HTTP\CURLRequest;
use JsonException;
use RuntimeException;
use Throwable;

/** Checks bounded, published GitHub releases without trusting HTML or redirects. */
final class GitHubReleaseChecker
{
    private const API_VERSION = '2026-03-10';
    private const MAX_RESPONSE_BYTES = 2_097_152;
    private const MAX_PACKAGE_BYTES = 536_870_912;
    private const VERSION_PATTERN = '/^(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)$/';

    public function __construct(
        private readonly CURLRequest $http,
        private readonly InstalledRelease $installed,
        private readonly UpdateCheckStore $store,
        private readonly string $lockPath,
        private readonly int $intervalSeconds,
    ) {
    }

    /** @return array<string, mixed> */
    public function status(): array
    {
        return $this->store->read($this->installed->version, $this->installed->sourceId());
    }

    public function isDue(): bool
    {
        $status = $this->status();
        $interval = ($status['status'] ?? null) === 'failed'
            ? min($this->intervalSeconds, 3600)
            : $this->intervalSeconds;

        return (int) ($status['checkedAt'] ?? 0) + $interval <= time();
    }

    /** @return array<string, mixed> */
    public function check(bool $force = false): array
    {
        $current = $this->status();
        if (!$force && !$this->isDue()) {
            return $current;
        }

        $lock = $this->lock();
        if ($lock === null) {
            return $current;
        }
        try {
            if (!$force && !$this->isDue()) {
                return $this->status();
            }

            return $this->request($this->status());
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /**
     * @param array<string, mixed> $previous
     * @return array<string, mixed>
     */
    private function request(array $previous): array
    {
        $headers = [
            'Accept' => 'application/vnd.github+json',
            'User-Agent' => 'FusionGEN/' . $this->installed->version,
            'X-GitHub-Api-Version' => self::API_VERSION,
        ];
        $etag = is_string($previous['etag'] ?? null) ? $previous['etag'] : '';
        if ($etag !== '') {
            $headers['If-None-Match'] = $etag;
        }

        try {
            $response = $this->http->get($this->installed->releasesApiUrl(), [
                'connect_timeout' => 3,
                'timeout' => 7,
                'http_errors' => false,
                'allow_redirects' => false,
                'verify' => true,
                'headers' => $headers,
            ]);
        } catch (Throwable $exception) {
            log_message('warning', 'FusionGEN update check failed: {type}', [
                'type' => $exception::class,
            ]);

            return $this->failed($previous, 'network');
        }

        $responseEtag = $this->etag($response->getHeaderLine('ETag'));
        if ($response->getStatusCode() === 304) {
            $remoteVersion = is_string($previous['remoteVersion'] ?? null)
                ? $previous['remoteVersion']
                : '';
            if (
                (int) ($previous['lastSuccessfulCheckAt'] ?? 0) <= 0
                || preg_match(self::VERSION_PATTERN, $remoteVersion) !== 1
            ) {
                return $this->failed($previous, 'invalid_cache');
            }
            $previous['status'] = version_compare(
                $remoteVersion,
                $this->installed->version,
                '>',
            ) ? 'available' : 'current';
            $previous['checkedAt'] = time();
            $previous['lastSuccessfulCheckAt'] = time();
            $previous['localVersion'] = $this->installed->version;
            $previous['etag'] = $responseEtag !== '' ? $responseEtag : $etag;
            $previous['failure'] = '';
            $previous['source'] = $this->installed->sourceId();
            $this->store->write($previous, $this->installed->version);

            return $this->status();
        }
        if ($response->getStatusCode() !== 200) {
            return $this->failed($previous, 'http');
        }
        $contentType = strtolower(trim(explode(
            ';',
            $response->getHeaderLine('Content-Type'),
            2,
        )[0]));
        if ($contentType !== 'application/json') {
            return $this->failed($previous, 'content_type');
        }

        $body = (string) $response->getBody();
        if ($body === '' || strlen($body) > self::MAX_RESPONSE_BYTES) {
            return $this->failed($previous, 'response_size');
        }
        try {
            $releases = json_decode($body, true, 16, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return $this->failed($previous, 'invalid_json');
        }
        if (!is_array($releases)) {
            return $this->failed($previous, 'invalid_json');
        }

        $release = $this->highestRelease($releases);
        if ($release === null) {
            return $this->failed($previous, 'no_release');
        }
        $remoteVersion = $release['version'];
        $status = version_compare(
            $remoteVersion,
            $this->installed->version,
            '>',
        ) ? 'available' : 'current';
        $result = [
            'status' => $status,
            'checkedAt' => time(),
            'lastSuccessfulCheckAt' => time(),
            'localVersion' => $this->installed->version,
            'remoteVersion' => $remoteVersion,
            'releaseUrl' => $release['releaseUrl'],
            'etag' => $responseEtag,
            'failure' => '',
            'assets' => $release['assets'],
            'source' => $this->installed->sourceId(),
        ];
        $this->store->write($result, $this->installed->version);

        return $this->status();
    }

    /**
     * @param list<mixed> $releases
     * @return array<string, mixed>|null
     */
    private function highestRelease(array $releases): ?array
    {
        $highest = null;
        foreach (array_slice($releases, 0, 100) as $release) {
            $candidate = $this->release($release);
            if (
                $candidate !== null
                && (
                    $highest === null
                    || version_compare($candidate['version'], $highest['version'], '>')
                )
            ) {
                $highest = $candidate;
            }
        }

        return $highest;
    }

    /** @return array<string, mixed>|null */
    private function release(mixed $release): ?array
    {
        if (
            !is_array($release)
            || ($release['draft'] ?? true) !== false
            || ($release['prerelease'] ?? true) !== false
            || ($this->installed->branch !== ''
                && ($release['target_commitish'] ?? null) !== $this->installed->branch)
        ) {
            return null;
        }
        $tag = is_string($release['tag_name'] ?? null)
            ? $release['tag_name']
            : '';
        $version = str_starts_with($tag, 'v') ? substr($tag, 1) : $tag;
        $releaseUrl = $this->releaseUrl($release['html_url'] ?? null, $tag);
        if (
            preg_match(self::VERSION_PATTERN, $version) !== 1
            || $tag !== 'v' . $version
            || $releaseUrl === ''
            || !is_string($release['published_at'] ?? null)
            || strtotime($release['published_at']) === false
        ) {
            return null;
        }

        $assets = $this->assets($release['assets'] ?? null, $version);

        return count($assets) === 3
            ? compact('version', 'releaseUrl', 'assets')
            : null;
    }

    /** @return list<array{name: string, url: string, digest: string, size: int}> */
    private function assets(mixed $assets, string $version): array
    {
        if (!is_array($assets) || count($assets) > 100) {
            return [];
        }
        $expected = [
            'fusiongen-' . $version . '.zip' => self::MAX_PACKAGE_BYTES,
            'fusiongen-' . $version . '.manifest.json' => 1_048_576,
            'fusiongen-' . $version . '.sig' => 65_536,
        ];
        $found = [];
        foreach ($assets as $asset) {
            if (!is_array($asset)) {
                continue;
            }
            $name = is_string($asset['name'] ?? null) ? $asset['name'] : '';
            if (!isset($expected[$name]) || isset($found[$name])) {
                continue;
            }
            $url = $this->assetUrl(
                $asset['browser_download_url'] ?? null,
                'v' . $version,
                $name,
            );
            $digest = is_string($asset['digest'] ?? null) ? $asset['digest'] : '';
            $size = filter_var($asset['size'] ?? null, FILTER_VALIDATE_INT);
            if (
                $url === ''
                || ($asset['state'] ?? null) !== 'uploaded'
                || preg_match('/^sha256:[a-f0-9]{64}$/', $digest) !== 1
                || !is_int($size)
                || $size <= 0
                || $size > $expected[$name]
            ) {
                return [];
            }
            $found[$name] = compact('name', 'url', 'digest', 'size');
        }
        ksort($found, SORT_STRING);

        return array_values($found);
    }

    /**
     * @param array<string, mixed> $previous
     * @return array<string, mixed>
     */
    private function failed(array $previous, string $reason): array
    {
        $previous['status'] = 'failed';
        $previous['checkedAt'] = time();
        $previous['localVersion'] = $this->installed->version;
        $previous['failure'] = $reason;
        $previous['source'] = $this->installed->sourceId();
        $this->store->write($previous, $this->installed->version);

        return $this->status();
    }

    /** @return resource|null */
    private function lock()
    {
        $directory = dirname($this->lockPath);
        if (
            !is_dir($directory)
            && !mkdir($directory, 0700, true)
            && !is_dir($directory)
        ) {
            throw new RuntimeException('The update-check lock directory could not be created.');
        }
        if (
            is_link($directory)
            || is_link($this->lockPath)
            || (file_exists($this->lockPath) && !is_file($this->lockPath))
        ) {
            throw new RuntimeException('The update-check lock path is unsafe.');
        }
        $writeRoot = realpath(WRITEPATH);
        $lockDirectory = realpath($directory);
        if (
            $writeRoot === false
            || $lockDirectory === false
            || !str_starts_with(
                $lockDirectory . DIRECTORY_SEPARATOR,
                rtrim($writeRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR,
            )
        ) {
            throw new RuntimeException('The update-check lock path is unsafe.');
        }
        $handle = fopen($this->lockPath, 'c+b');
        if ($handle === false) {
            throw new RuntimeException('The update-check lock could not be opened.');
        }
        @chmod($this->lockPath, 0600);
        if (!flock($handle, LOCK_EX | LOCK_NB)) {
            fclose($handle);

            return null;
        }

        return $handle;
    }

    private function etag(string $etag): string
    {
        return strlen($etag) <= 512
            && preg_match('/^[\x20-\x7E]*$/', $etag) === 1
                ? $etag
                : '';
    }

    private function releaseUrl(mixed $value, string $tag): string
    {
        $expectedPath = '/'
            . $this->installed->repository
            . '/releases/tag/'
            . rawurlencode($tag);

        return $this->githubUrl($value, $expectedPath);
    }

    private function assetUrl(mixed $value, string $tag, string $name): string
    {
        $expectedPath = '/'
            . $this->installed->repository
            . '/releases/download/'
            . rawurlencode($tag)
            . '/'
            . rawurlencode($name);

        return $this->githubUrl($value, $expectedPath);
    }

    private function githubUrl(mixed $value, string $expectedPath): string
    {
        if (!is_string($value) || strlen($value) > 2048) {
            return '';
        }
        $parts = parse_url($value);
        if (
            !is_array($parts)
            || ($parts['scheme'] ?? null) !== 'https'
            || strtolower((string) ($parts['host'] ?? '')) !== 'github.com'
            || strcasecmp((string) ($parts['path'] ?? ''), $expectedPath) !== 0
            || isset($parts['port'])
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['query'])
            || isset($parts['fragment'])
        ) {
            return '';
        }

        return $value;
    }
}
