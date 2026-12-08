<?php

declare(strict_types=1);

namespace FusionGen\Packages;

use CodeIgniter\Cache\CacheInterface;
use DirectoryIterator;
use Throwable;

/** Stores validated package manifests while still detecting filesystem changes. */
final class PackageDiscoveryCache
{
    private const CACHE_TTL = 86_400;
    private const FORMAT_VERSION = 4;

    public function __construct(
        private readonly CacheInterface $cache,
        private readonly string $signingKey,
        private readonly int $validationSeconds = 0,
    ) {
    }

    /**
     * @return list<array{slug: string, path: string, manifest: array<string, mixed>}>|null
     */
    public function load(
        string $key,
        string $root,
        PackageType $type,
    ): ?array {
        if (strlen($this->signingKey) < 32) {
            return null;
        }

        try {
            $cached = $this->cache->get($this->scopedKey($key, $root));
        } catch (Throwable $exception) {
            $this->reportFailure('read', $type, $exception);

            return null;
        }

        if (
            !is_array($cached)
            || ($cached['version'] ?? null) !== self::FORMAT_VERSION
            || !is_array($cached['root'] ?? null)
            || !is_array($cached['packages'] ?? null)
            || !is_int($cached['validated_at'] ?? null)
            || count($cached['packages']) > 4_096
            || !$this->authenticated($cached)
            || !$this->sameSignature($root, $cached['root'], true)
        ) {
            return null;
        }

        $now = time();
        $validatedAt = $cached['validated_at'];
        $validateSources = $this->validationSeconds <= 0
            || $validatedAt < ($now - $this->validationSeconds)
            || $validatedAt > ($now + 60);
        $packages = [];
        $seen = [];
        foreach ($cached['packages'] as $index => $package) {
            if (!is_array($package)) {
                return null;
            }

            $slug = $package['slug'] ?? null;
            $cachedPath = $package['path'] ?? null;
            $manifest = $package['manifest'] ?? null;
            $manifestSignature = $package['manifest_signature'] ?? null;
            if (
                !is_string($slug)
                || preg_match('/^[a-z][a-z0-9_-]*$/D', $slug) !== 1
                || isset($seen[$slug])
                || !is_string($cachedPath)
                || basename($cachedPath) !== $slug
                || !str_starts_with($cachedPath . DIRECTORY_SEPARATOR, $root . DIRECTORY_SEPARATOR)
                || !is_array($manifest)
                || !is_array($manifestSignature)
            ) {
                return null;
            }

            $resolvedPackagePath = $cachedPath;
            if ($validateSources) {
                $packagePath = $root . DIRECTORY_SEPARATOR . $slug;
                $resolvedPackagePath = realpath($packagePath);
                $manifestPath = $packagePath . DIRECTORY_SEPARATOR . 'manifest.json';
                if (
                    $resolvedPackagePath === false
                    || is_link($packagePath)
                    || !str_starts_with(
                        $resolvedPackagePath . DIRECTORY_SEPARATOR,
                        $root . DIRECTORY_SEPARATOR,
                    )
                    || !$this->sameSignature($manifestPath, $manifestSignature, false)
                ) {
                    return null;
                }

                $cached['packages'][$index]['path'] = $resolvedPackagePath;
            }

            $packages[] = [
                'slug' => $slug,
                'path' => $resolvedPackagePath,
                'manifest' => $manifest,
            ];
            $seen[$slug] = true;
        }

        if ($validateSources) {
            $this->refreshValidation($key, $root, $type, $cached, $now);
        }

        return $packages;
    }

    /**
     * @param list<array{slug: string, path: string, manifest: array<string, mixed>}> $packages
     */
    public function save(
        string $key,
        string $root,
        PackageType $type,
        array $packages,
    ): void {
        if (strlen($this->signingKey) < 32) {
            return;
        }

        $rootSignature = $this->signature($root, true);
        if ($rootSignature === null || !$this->completePackageSet($root, $packages)) {
            return;
        }

        $cachedPackages = [];
        foreach ($packages as $package) {
            $manifestSignature = $this->signature(
                $package['path'] . DIRECTORY_SEPARATOR . 'manifest.json',
                false,
            );
            if ($manifestSignature === null) {
                return;
            }

            $cachedPackages[] = [
                'slug' => $package['slug'],
                'path' => $package['path'],
                'manifest' => $package['manifest'],
                'manifest_signature' => $manifestSignature,
            ];
        }

        $payload = [
            'version' => self::FORMAT_VERSION,
            'root' => $rootSignature,
            'packages' => $cachedPackages,
            'validated_at' => time(),
        ];
        $payload['authentication'] = $this->authentication($payload);

        try {
            $this->cache->save($this->scopedKey($key, $root), $payload, self::CACHE_TTL);
        } catch (Throwable $exception) {
            $this->reportFailure('write', $type, $exception);
        }
    }

    public function delete(string $key, string $root, PackageType $type): void
    {
        try {
            $this->cache->delete($this->scopedKey($key, $root));
        } catch (Throwable $exception) {
            $this->reportFailure('delete', $type, $exception);
        }
    }

    /**
     * @param array<string, mixed> $expected
     */
    private function sameSignature(string $path, array $expected, bool $directory): bool
    {
        $actual = $this->signature($path, $directory);

        return $actual !== null && $actual === $expected;
    }

    private function scopedKey(string $key, string $root): string
    {
        $resolvedRoot = realpath($root);
        $identity = $resolvedRoot !== false ? $resolvedRoot : $root;

        return $key . '_' . substr(hash('sha256', $identity), 0, 16);
    }

    /** @param array<string, mixed> $cached */
    private function authenticated(array $cached): bool
    {
        $authentication = $cached['authentication'] ?? null;
        if (!is_string($authentication) || preg_match('/^[a-f0-9]{64}$/D', $authentication) !== 1) {
            return false;
        }

        unset($cached['authentication']);

        return hash_equals($this->authentication($cached), $authentication);
    }

    /** @param array<string, mixed> $payload */
    private function authentication(array $payload): string
    {
        return hash_hmac('sha256', serialize($payload), $this->signingKey);
    }

    /** @param array<string, mixed> $cached */
    private function refreshValidation(
        string $key,
        string $root,
        PackageType $type,
        array $cached,
        int $validatedAt,
    ): void {
        unset($cached['authentication']);
        $cached['validated_at'] = $validatedAt;
        $cached['authentication'] = $this->authentication($cached);

        try {
            $this->cache->save($this->scopedKey($key, $root), $cached, self::CACHE_TTL);
        } catch (Throwable $exception) {
            $this->reportFailure('validation refresh', $type, $exception);
        }
    }

    /**
     * Do not cache incomplete discovery results. This keeps a directory with a
     * missing or invalid manifest discoverable immediately after it is fixed.
     *
     * @param list<array{slug: string, path: string, manifest: array<string, mixed>}> $packages
     */
    private function completePackageSet(string $root, array $packages): bool
    {
        $discovered = [];
        foreach ($packages as $package) {
            $discovered[$package['slug']] = true;
        }

        foreach (new DirectoryIterator($root) as $entry) {
            if ($entry->isDot() || !$entry->isDir() || $entry->isLink()) {
                continue;
            }

            $slug = $entry->getFilename();
            if (
                preg_match('/^[a-z][a-z0-9_-]*$/D', $slug) === 1
                && !isset($discovered[$slug])
            ) {
                return false;
            }
        }

        return true;
    }

    /** @return array{path: string, modified: int, changed: int, size?: int}|null */
    private function signature(string $path, bool $directory): ?array
    {
        clearstatcache(true, $path);
        if (
            ($directory && !is_dir($path))
            || (!$directory && !is_file($path))
            || is_link($path)
        ) {
            return null;
        }

        $resolved = realpath($path);
        if ($resolved === false) {
            return null;
        }

        try {
            $stat = stat($resolved);
        } catch (Throwable) {
            $stat = false;
        }
        if (!is_array($stat)) {
            return null;
        }

        $signature = [
            'path' => $resolved,
            'modified' => (int) $stat['mtime'],
            'changed' => (int) $stat['ctime'],
        ];
        if (!$directory) {
            $signature['size'] = (int) $stat['size'];
        }

        return $signature;
    }

    private function reportFailure(string $operation, PackageType $type, Throwable $exception): void
    {
        if (!function_exists('log_message')) {
            return;
        }

        log_message('warning', '{type} discovery cache {operation} failed: {message}', [
            'type' => ucfirst($type->value),
            'operation' => $operation,
            'message' => $exception->getMessage(),
        ]);
    }
}
