<?php

declare(strict_types=1);

namespace FusionGen\Updates;

use JsonException;
use RuntimeException;

/** Persists bounded update-check state with an atomic Windows/Linux replacement. */
final class UpdateCheckStore
{
    private const MAX_BYTES = 65_536;

    public function __construct(
        private readonly string $path,
        private readonly string $writeRoot,
    ) {
    }

    /** @return array<string, mixed> */
    public function read(string $localVersion, string $source = ''): array
    {
        $fallback = $this->fallback($localVersion);
        if (
            !is_file($this->path)
            || is_link(dirname($this->path))
            || is_link($this->path)
        ) {
            return $fallback;
        }
        $size = filesize($this->path);
        if (!is_int($size) || $size < 2 || $size > self::MAX_BYTES) {
            return $fallback;
        }
        $contents = file_get_contents($this->path);
        if (!is_string($contents)) {
            return $fallback;
        }
        try {
            $data = json_decode($contents, true, 12, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return $fallback;
        }

        if (!is_array($data) || ($source !== '' && ($data['source'] ?? '') !== $source)) {
            return $fallback;
        }

        return $this->normalize($data, $localVersion);
    }

    /** @param array<string, mixed> $status */
    public function write(array $status, string $localVersion): void
    {
        $status = $this->normalize($status, $localVersion);
        $directory = dirname($this->path);
        if (
            !is_dir($directory)
            && !mkdir($directory, 0700, true)
            && !is_dir($directory)
        ) {
            throw new RuntimeException('The update status directory could not be created.');
        }
        $this->assertSafeDirectory($directory);
        if (is_link($this->path)) {
            throw new RuntimeException('The update status path is unsafe.');
        }

        $json = json_encode(
            $status,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        ) . PHP_EOL;
        $temporary = tempnam($directory, 'fusiongen-update-');
        if ($temporary === false) {
            throw new RuntimeException('The update status temporary file could not be created.');
        }
        try {
            if (file_put_contents($temporary, $json, LOCK_EX) === false) {
                throw new RuntimeException('The update status could not be written.');
            }
            @chmod($temporary, 0600);
            if (!@rename($temporary, $this->path)) {
                $this->replaceOnWindows($temporary);
            }
        } finally {
            if (is_file($temporary)) {
                @unlink($temporary);
            }
        }
    }

    /** @return array<string, mixed> */
    private function fallback(string $localVersion): array
    {
        return [
            'status' => 'never',
            'checkedAt' => 0,
            'lastSuccessfulCheckAt' => 0,
            'localVersion' => $localVersion,
            'remoteVersion' => '',
            'releaseUrl' => '',
            'etag' => '',
            'failure' => '',
            'assets' => [],
            'source' => '',
        ];
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function normalize(array $data, string $localVersion): array
    {
        $status = is_string($data['status'] ?? null)
            && in_array($data['status'], ['never', 'current', 'available', 'failed'], true)
                ? $data['status']
                : 'never';
        $remoteVersion = $this->text($data['remoteVersion'] ?? null, 64);
        $releaseUrl = $this->githubUrl($data['releaseUrl'] ?? null);
        $etag = $this->header($data['etag'] ?? null);
        $failure = $this->text($data['failure'] ?? null, 32);
        $assets = [];
        if (is_array($data['assets'] ?? null)) {
            foreach (array_slice($data['assets'], 0, 3) as $asset) {
                if (!is_array($asset)) {
                    continue;
                }
                $name = $this->text($asset['name'] ?? null, 191);
                $url = $this->githubUrl($asset['url'] ?? null);
                $digest = $this->text($asset['digest'] ?? null, 71);
                $size = filter_var($asset['size'] ?? null, FILTER_VALIDATE_INT);
                if (
                    $name !== ''
                    && $url !== ''
                    && preg_match('/^sha256:[a-f0-9]{64}$/', $digest) === 1
                    && is_int($size)
                    && $size > 0
                    && $size <= 536_870_912
                ) {
                    $assets[] = compact('name', 'url', 'digest', 'size');
                }
            }
        }
        if (
            in_array($status, ['current', 'available'], true)
            && preg_match(
                '/^(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)$/',
                $remoteVersion,
            ) === 1
        ) {
            $status = version_compare($remoteVersion, $localVersion, '>')
                ? 'available'
                : 'current';
        }

        return [
            'status' => $status,
            'checkedAt' => $this->timestamp($data['checkedAt'] ?? null),
            'lastSuccessfulCheckAt' => $this->timestamp(
                $data['lastSuccessfulCheckAt'] ?? null,
            ),
            'localVersion' => $localVersion,
            'remoteVersion' => $remoteVersion,
            'releaseUrl' => $releaseUrl,
            'etag' => $etag,
            'failure' => $failure,
            'assets' => $assets,
            'source' => $this->text($data['source'] ?? null, 64),
        ];
    }

    private function assertSafeDirectory(string $directory): void
    {
        $writeRoot = realpath($this->writeRoot);
        $statusDirectory = realpath($directory);
        if (
            $writeRoot === false
            || $statusDirectory === false
            || is_link($directory)
            || !str_starts_with(
                $statusDirectory . DIRECTORY_SEPARATOR,
                rtrim($writeRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR,
            )
        ) {
            throw new RuntimeException('The update status directory is unsafe.');
        }
    }

    private function replaceOnWindows(string $temporary): void
    {
        if (!is_file($this->path)) {
            throw new RuntimeException('The update status could not be installed.');
        }
        $previous = $this->path . '.previous';
        if (is_link($previous) || (is_file($previous) && !@unlink($previous))) {
            throw new RuntimeException('The previous update status could not be removed.');
        }
        if (!@rename($this->path, $previous)) {
            throw new RuntimeException('The current update status could not be preserved.');
        }
        if (!@rename($temporary, $this->path)) {
            @rename($previous, $this->path);
            throw new RuntimeException('The update status could not be replaced.');
        }
        @unlink($previous);
    }

    private function timestamp(mixed $value): int
    {
        $value = filter_var($value, FILTER_VALIDATE_INT);

        return is_int($value) && $value >= 0 && $value <= 2_147_483_647
            ? $value
            : 0;
    }

    private function text(mixed $value, int $maximum): string
    {
        return is_string($value) && strlen($value) <= $maximum
            ? $value
            : '';
    }

    private function header(mixed $value): string
    {
        return is_string($value)
            && strlen($value) <= 512
            && preg_match('/^[\x20-\x7E]*$/', $value) === 1
                ? $value
                : '';
    }

    private function githubUrl(mixed $value): string
    {
        if (!is_string($value) || strlen($value) > 2048) {
            return '';
        }
        $parts = parse_url($value);
        if (
            !is_array($parts)
            || ($parts['scheme'] ?? null) !== 'https'
            || !in_array(
                strtolower((string) ($parts['host'] ?? '')),
                ['github.com', 'api.github.com'],
                true,
            )
            || isset($parts['port'])
            || isset($parts['user'])
            || isset($parts['pass'])
        ) {
            return '';
        }

        return $value;
    }
}
