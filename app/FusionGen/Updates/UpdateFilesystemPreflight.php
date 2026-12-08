<?php

declare(strict_types=1);

namespace FusionGen\Updates;

use CodeIgniter\Cache\CacheInterface;
use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Throwable;

/** Reports the exact current filesystem obstacles to a future atomic update. */
final class UpdateFilesystemPreflight
{
    private const CACHE_KEY = 'fusiongen_update_preflight_v1';
    private const MAX_REPORTED_ISSUES = 50;

    /** @param list<string> $managedDirectories @param list<string> $managedFiles */
    public function __construct(
        private readonly string $root,
        private readonly array $managedDirectories,
        private readonly array $managedFiles,
        private readonly ?CacheInterface $cache = null,
        private readonly int $cacheTtl = 60,
    ) {
    }

    /** @return array<string, mixed> */
    public function inspect(bool $fresh = false): array
    {
        if (!$fresh && $this->cache !== null) {
            try {
                $cached = $this->cache->get(self::CACHE_KEY);
                if ($this->isCachedResult($cached)) {
                    return $cached;
                }
            } catch (Throwable) {
                // A cache outage must never block an update preflight.
            }
        }

        $result = $this->inspectFilesystem();
        if (!$fresh && $this->cache !== null) {
            try {
                $this->cache->save(self::CACHE_KEY, $result, max(1, $this->cacheTtl));
            } catch (Throwable) {
                // The freshly inspected result remains authoritative.
            }
        }

        return $result;
    }

    /** @return array<string, mixed> */
    private function inspectFilesystem(): array
    {
        clearstatcache(true);
        $issues = [];
        $issueCount = 0;
        $checkedDirectories = [];
        $protected = $this->protectedPaths();

        $this->inspectDirectory(
            rtrim($this->root, DIRECTORY_SEPARATOR),
            $issues,
            $issueCount,
            $checkedDirectories,
        );
        foreach ($this->managedDirectories as $relative) {
            $path = $this->root . str_replace('/', DIRECTORY_SEPARATOR, $relative);
            if (!is_dir($path)) {
                $this->issue($issues, $issueCount, $path, 'missing');
                continue;
            }
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator(
                    $path,
                    FilesystemIterator::SKIP_DOTS,
                ),
                RecursiveIteratorIterator::SELF_FIRST,
                RecursiveIteratorIterator::CATCH_GET_CHILD,
            );
            foreach ($iterator as $entry) {
                $entryPath = $entry->getPathname();
                if ($entry->isLink()) {
                    $this->issue($issues, $issueCount, $entryPath, 'symlink');
                    continue;
                }
                if ($entry->isDir()) {
                    $this->inspectDirectory(
                        $entryPath,
                        $issues,
                        $issueCount,
                        $checkedDirectories,
                    );
                    continue;
                }
                if (!$entry->isFile() || isset($protected[$this->normalize($entryPath)])) {
                    continue;
                }
                if (!$entry->isReadable()) {
                    $this->issue($issues, $issueCount, $entryPath, 'not_readable');
                }
                $this->inspectDirectory(
                    $entry->getPath(),
                    $issues,
                    $issueCount,
                    $checkedDirectories,
                );
                if (PHP_OS_FAMILY === 'Windows' && !$entry->isWritable()) {
                    $this->issue($issues, $issueCount, $entryPath, 'not_writable');
                }
            }
        }
        foreach ($this->managedFiles as $relative) {
            $path = $this->root . str_replace('/', DIRECTORY_SEPARATOR, $relative);
            if (!is_file($path)) {
                $this->issue($issues, $issueCount, $path, 'missing');
                continue;
            }
            if (!is_readable($path)) {
                $this->issue($issues, $issueCount, $path, 'not_readable');
            }
            if (PHP_OS_FAMILY === 'Windows' && !is_writable($path)) {
                $this->issue($issues, $issueCount, $path, 'not_writable');
            }
            $this->inspectDirectory(
                dirname($path),
                $issues,
                $issueCount,
                $checkedDirectories,
            );
        }

        return [
            'ready' => $issueCount === 0,
            'platform' => PHP_OS_FAMILY,
            'processUser' => $this->processUser(),
            'issueCount' => $issueCount,
            'issues' => $issues,
            'issuesTruncated' => $issueCount > count($issues),
            'protectedCount' => count($protected),
        ];
    }

    private function isCachedResult(mixed $result): bool
    {
        return is_array($result)
            && is_bool($result['ready'] ?? null)
            && is_string($result['platform'] ?? null)
            && is_string($result['processUser'] ?? null)
            && is_int($result['issueCount'] ?? null)
            && is_array($result['issues'] ?? null)
            && is_bool($result['issuesTruncated'] ?? null)
            && is_int($result['protectedCount'] ?? null);
    }

    /**
     * @param list<array{path: string, reason: string}> $issues
     * @param array<string, true> $checked
     */
    private function inspectDirectory(
        string $path,
        array &$issues,
        int &$issueCount,
        array &$checked,
    ): void {
        $normalized = $this->normalize($path);
        if (isset($checked[$normalized])) {
            return;
        }
        $checked[$normalized] = true;
        if (!is_dir($path)) {
            $this->issue($issues, $issueCount, $path, 'missing');
            return;
        }
        if (!is_readable($path)) {
            $this->issue($issues, $issueCount, $path, 'not_readable');
        }
        if (!is_writable($path)) {
            $this->issue($issues, $issueCount, $path, 'not_writable');
        }
        if (PHP_OS_FAMILY !== 'Windows' && !is_executable($path)) {
            $this->issue($issues, $issueCount, $path, 'not_traversable');
        }
    }

    /** @return array<string, true> */
    private function protectedPaths(): array
    {
        $paths = [];
        $policy = new UpdatePathPolicy(
            $this->root,
            $this->managedDirectories,
            $this->managedFiles,
        );
        foreach ($policy->protectedRelativePaths() as $relative) {
            $paths[$this->normalize(
                $this->root . str_replace('/', DIRECTORY_SEPARATOR, $relative),
            )] = true;
        }

        return $paths;
    }

    /**
     * @param list<array{path: string, reason: string}> $issues
     */
    private function issue(
        array &$issues,
        int &$issueCount,
        string $path,
        string $reason,
    ): void {
        $issueCount++;
        if (count($issues) >= self::MAX_REPORTED_ISSUES) {
            return;
        }
        $issues[] = [
            'path' => $this->relativePath($path),
            'reason' => $reason,
        ];
    }

    private function relativePath(string $path): string
    {
        $root = $this->normalize($this->root);
        $path = $this->normalize($path);

        return str_starts_with($path, $root)
            ? ltrim(substr($path, strlen($root)), '/')
            : $path;
    }

    private function normalize(string $path): string
    {
        $path = str_replace('\\', '/', $path);
        if (PHP_OS_FAMILY === 'Windows') {
            $path = strtolower($path);
        }

        return rtrim($path, '/');
    }

    private function processUser(): string
    {
        if (
            function_exists('posix_geteuid')
            && function_exists('posix_getpwuid')
        ) {
            $account = posix_getpwuid(posix_geteuid());
            if (is_array($account) && is_string($account['name'] ?? null)) {
                return mb_substr($account['name'], 0, 128);
            }
        }
        foreach (['USERNAME', 'USER'] as $key) {
            $value = getenv($key);
            if (is_string($value) && $value !== '') {
                return mb_substr($value, 0, 128);
            }
        }

        return 'unknown';
    }
}
