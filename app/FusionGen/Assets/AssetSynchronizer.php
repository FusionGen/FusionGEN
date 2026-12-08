<?php

declare(strict_types=1);

namespace FusionGen\Assets;

use FilesystemIterator;
use FusionGen\Packages\PackageType;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;

final class AssetSynchronizer
{
    /** @var list<string> */
    private const FORBIDDEN_EXTENSIONS = [
        'php',
        'phtml',
        'phar',
        'cgi',
        'pl',
        'py',
        'sh',
        'bat',
        'cmd',
        'exe',
        'dll',
        'env',
        'ini',
        'conf',
        'yaml',
        'yml',
    ];

    /** @var list<string> */
    private const FORBIDDEN_FILENAMES = ['.env', 'composer.json', 'composer.lock', 'manifest.json', 'package.json'];

    /** @var list<string> */
    private const IGNORED_DEVELOPMENT_FILENAMES = ['composer.json', 'composer.lock', 'index.html', 'package.json'];

    public function __construct(
        private readonly AssetRegistry $registry,
        private readonly string $publicAssetsPath,
        private readonly string $lockPath,
    ) {
    }

    /**
     * Synchronizes only a single package. Source files remain authoritative.
     *
     * @param array<string, string> $additionalAssetRoots Relative public prefix to source Assets directory.
     * @return array{copied: int, unchanged: int, removed: int}
     */
    public function sync(PackageType $type, string $slug, string $assetsPath, array $additionalAssetRoots = []): array
    {
        $this->assertSlug($slug);
        $sourceRoot = realpath($assetsPath);
        if ($sourceRoot === false || !is_dir($sourceRoot) || is_link($assetsPath)) {
            return $this->removePublishedAssets($type, $slug);
        }

        $sources = [['root' => $sourceRoot, 'prefix' => '']];
        foreach ($additionalAssetRoots as $prefix => $path) {
            if (!is_string($prefix) || !is_string($path)) {
                throw new RuntimeException('Additional asset source is invalid.');
            }
            $this->assertRelativePath($prefix . '/asset.css');
            $root = realpath($path);
            if ($root === false || !is_dir($root) || is_link($path)) {
                throw new RuntimeException('Additional asset source is unavailable or unsafe.');
            }
            $sources[] = ['root' => $root, 'prefix' => rtrim($prefix, '/') . '/'];
        }

        $destinationRoot = $this->destinationRoot($type, $slug);
        $lock = $this->acquireLock($type, $slug);

        try {
            $records = $this->registry->recordsFor($type, $slug);
            $seen = [];
            $result = ['copied' => 0, 'unchanged' => 0, 'removed' => 0];
            foreach ($sources as $source) {
                $iterator = new RecursiveIteratorIterator(
                    new RecursiveDirectoryIterator($source['root'], FilesystemIterator::SKIP_DOTS),
                    RecursiveIteratorIterator::LEAVES_ONLY,
                );

                foreach ($iterator as $file) {
                    if (!$file instanceof SplFileInfo) {
                        continue;
                    }

                    if ($file->isLink()) {
                        throw new RuntimeException('Symbolic links are not allowed in package Assets directories.');
                    }
                    if (!$file->isFile()) {
                        continue;
                    }

                    $sourcePath = $file->getRealPath();
                    if ($sourcePath === false || !$this->isWithin($sourcePath, $source['root'])) {
                        throw new RuntimeException('Asset source path escaped its Assets directory.');
                    }

                    $relativePath = $source['prefix'] . str_replace(
                        DIRECTORY_SEPARATOR,
                        '/',
                        substr($sourcePath, strlen($source['root']) + 1),
                    );
                    if ($this->isIgnoredDevelopmentPath($relativePath)) {
                        continue;
                    }
                    $this->assertRelativePath($relativePath);
                    $seen[$relativePath] = true;

                    $mtime = $file->getMTime();
                    $size = $file->getSize();
                    $existing = $records[$relativePath] ?? null;
                    $publicPath = $destinationRoot
                        . DIRECTORY_SEPARATOR
                        . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
                    if (
                        $existing !== null
                        && (int) $existing['mtime'] === $mtime
                        && (int) $existing['size'] === $size
                        && $existing['status'] === 'published'
                        && $this->publishedFileIsCurrent(
                            $publicPath,
                            $size,
                            (string) ($existing['content_hash'] ?? ''),
                        )
                    ) {
                        $result['unchanged']++;
                        continue;
                    }

                    $hash = hash_file('sha256', $sourcePath);
                    if ($hash === false) {
                        throw new RuntimeException('Unable to hash asset source file.');
                    }

                    $this->copyAtomically($sourcePath, $publicPath, $destinationRoot);
                    $this->registry->upsert($type, $slug, [
                        'source_path' => $relativePath,
                        'public_path' => $this->publicRelativePath($type, $slug, $relativePath),
                        'mtime' => $mtime,
                        'size' => $size,
                        'content_hash' => $hash,
                        'version' => substr($hash, 0, 12),
                        'status' => 'published',
                        'published_at' => gmdate('Y-m-d H:i:s'),
                    ]);
                    $result['copied']++;
                }
            }

            foreach ($records as $sourcePath => $record) {
                if (isset($seen[$sourcePath])) {
                    continue;
                }

                $this->removePublicFile($destinationRoot, (string) $record['public_path']);
                $this->registry->delete($type, $slug, $sourcePath);
                $result['removed']++;
            }

            return $result;
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /** @return array{copied: int, unchanged: int, removed: int} */
    public function removePublishedAssets(PackageType $type, string $slug): array
    {
        $this->assertSlug($slug);
        $destinationRoot = $this->destinationRoot($type, $slug);
        $lock = $this->acquireLock($type, $slug);

        try {
            $removed = 0;
            foreach ($this->registry->recordsFor($type, $slug) as $sourcePath => $record) {
                $this->removePublicFile($destinationRoot, (string) $record['public_path']);
                $this->registry->delete($type, $slug, $sourcePath);
                $removed++;
            }

            return ['copied' => 0, 'unchanged' => 0, 'removed' => $removed];
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    private function destinationRoot(PackageType $type, string $slug): string
    {
        $documentRoot = realpath(FCPATH);
        if ($documentRoot === false || !is_dir($documentRoot) || is_link($this->publicAssetsPath)) {
            throw new RuntimeException('Public asset root must not be a symbolic link.');
        }
        $this->ensureDirectoryWithin($this->publicAssetsPath, $documentRoot);
        $publicRoot = realpath($this->publicAssetsPath);
        if (
            $publicRoot === false
            || !is_dir($publicRoot)
            || !$this->isWithin($publicRoot, $documentRoot)
        ) {
            throw new RuntimeException('Public asset root is unavailable.');
        }

        $root = $publicRoot
            . DIRECTORY_SEPARATOR
            . $type->publicDirectory()
            . DIRECTORY_SEPARATOR
            . $slug;
        $this->ensureDirectoryWithin($root, $publicRoot);
        $resolved = realpath($root);
        if (
            $resolved === false
            || is_link($root)
            || !$this->isWithin($resolved, $publicRoot)
        ) {
            throw new RuntimeException('Unable to create public asset directory.');
        }

        return $resolved;
    }

    /** @return resource */
    private function acquireLock(PackageType $type, string $slug)
    {
        $writeRoot = realpath(WRITEPATH);
        if ($writeRoot === false || is_link($this->lockPath)) {
            throw new RuntimeException('Unable to create asset lock directory.');
        }
        $this->ensureDirectoryWithin($this->lockPath, $writeRoot);
        $lockRoot = realpath($this->lockPath);
        if (
            $writeRoot === false
            || $lockRoot === false
            || !$this->isWithin($lockRoot, $writeRoot)
        ) {
            throw new RuntimeException('Asset lock directory escaped the writable directory.');
        }

        $lock = fopen($this->lockPath . DIRECTORY_SEPARATOR . $type->value . '-' . $slug . '.lock', 'c');
        if ($lock === false || !flock($lock, LOCK_EX)) {
            throw new RuntimeException('Unable to acquire package asset lock.');
        }

        return $lock;
    }

    private function copyAtomically(
        string $sourcePath,
        string $destinationPath,
        string $destinationRoot,
    ): void
    {
        $destinationDirectory = dirname($destinationPath);
        $this->ensureDirectoryWithin($destinationDirectory, $destinationRoot);

        $temporaryPath = $destinationPath . '.tmp-' . bin2hex(random_bytes(8));
        if (!copy($sourcePath, $temporaryPath)) {
            throw new RuntimeException('Unable to copy asset to temporary file.');
        }

        if (is_link($destinationPath) || (file_exists($destinationPath) && !is_file($destinationPath))) {
            @unlink($temporaryPath);
            throw new RuntimeException('Public asset destination is unsafe.');
        }
        if (!@rename($temporaryPath, $destinationPath)) {
            if (is_file($destinationPath) && !is_link($destinationPath)) {
                @unlink($destinationPath);
            }
            if (!rename($temporaryPath, $destinationPath)) {
                @unlink($temporaryPath);
                throw new RuntimeException('Unable to publish asset atomically.');
            }
        }
    }

    private function publishedFileIsCurrent(
        string $path,
        int $expectedSize,
        string $expectedHash,
    ): bool {
        if (
            $expectedHash === ''
            || !is_file($path)
            || is_link($path)
            || filesize($path) !== $expectedSize
        ) {
            return false;
        }

        $hash = hash_file('sha256', $path);

        return is_string($hash) && hash_equals($expectedHash, $hash);
    }

    private function removePublicFile(string $destinationRoot, string $publicPath): void
    {
        $prefix = 'assets/';
        if (!str_starts_with($publicPath, $prefix)) {
            throw new RuntimeException('Asset registry contains an invalid public path.');
        }

        $relativePath = substr($publicPath, strlen('assets/' . $this->pathSegment($destinationRoot) . '/'));
        if ($relativePath === false || $relativePath === '') {
            throw new RuntimeException('Asset registry public path escaped its package directory.');
        }
        $this->assertRelativePath($relativePath);

        $path = $destinationRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
        if (!$this->existingDirectoryIsSafe(dirname($path), $destinationRoot)) {
            return;
        }
        if (is_link($path)) {
            throw new RuntimeException('Public asset path is a symbolic link.');
        }
        if ($this->isWithin($path, $destinationRoot) && is_file($path) && !is_link($path)) {
            unlink($path);
        }
    }

    private function publicRelativePath(PackageType $type, string $slug, string $relativePath): string
    {
        return 'assets/' . $type->publicDirectory() . '/' . $slug . '/' . $relativePath;
    }

    private function pathSegment(string $destinationRoot): string
    {
        $segments = explode(DIRECTORY_SEPARATOR, trim($destinationRoot, DIRECTORY_SEPARATOR));
        $slug = array_pop($segments);
        $packageDirectory = array_pop($segments);

        return $packageDirectory . '/' . $slug;
    }

    private function assertSlug(string $slug): void
    {
        if (!preg_match('/^[a-z][a-z0-9_-]*$/', $slug)) {
            throw new RuntimeException('Package slug is invalid.');
        }
    }

    private function assertRelativePath(string $path): void
    {
        $parts = explode('/', $path);
        foreach ($parts as $part) {
            if ($part === '' || $part === '.' || $part === '..' || str_starts_with($part, '.')) {
                throw new RuntimeException('Asset path is invalid.');
            }
        }

        $filename = strtolower((string) end($parts));
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        if (
            in_array($filename, self::FORBIDDEN_FILENAMES, true)
            || in_array($extension, self::FORBIDDEN_EXTENSIONS, true)
        ) {
            throw new RuntimeException(sprintf('Asset file "%s" is not publishable.', $path));
        }
    }

    private function isIgnoredDevelopmentPath(string $path): bool
    {
        $parts = explode('/', $path);
        $filename = strtolower((string) end($parts));
        if ($filename === '.env') {
            return false;
        }
        if (in_array($filename, self::IGNORED_DEVELOPMENT_FILENAMES, true)) {
            return true;
        }

        foreach ($parts as $part) {
            if (str_starts_with($part, '.')) {
                return true;
            }
        }

        return false;
    }

    private function isWithin(string $path, string $root): bool
    {
        $rootPrefix = rtrim(
            str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $root),
            DIRECTORY_SEPARATOR,
        ) . DIRECTORY_SEPARATOR;
        $candidate = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
        if (PHP_OS_FAMILY === 'Windows') {
            $rootPrefix = strtolower($rootPrefix);
            $candidate = strtolower($candidate);
        }

        return str_starts_with($candidate, $rootPrefix);
    }

    private function ensureDirectoryWithin(string $directory, string $root): void
    {
        if (!$this->isWithin($directory, $root) && $directory !== $root) {
            throw new RuntimeException('Asset directory escaped its public root.');
        }
        $relative = ltrim(substr($directory, strlen($root)), '/\\');
        $current = $root;
        foreach (preg_split('#[\\\\/]#', $relative) ?: [] as $segment) {
            if ($segment === '') {
                continue;
            }
            $current .= DIRECTORY_SEPARATOR . $segment;
            if (is_link($current)) {
                throw new RuntimeException('Asset directory contains a symbolic link.');
            }
            if (!is_dir($current) && !mkdir($current, 0775)) {
                throw new RuntimeException('Unable to create public asset subdirectory.');
            }
        }
    }

    private function existingDirectoryIsSafe(string $directory, string $root): bool
    {
        if (!file_exists($directory) && !is_link($directory)) {
            return false;
        }
        $resolved = realpath($directory);
        if (
            $resolved === false
            || !is_dir($resolved)
            || !$this->isWithin($resolved, $root)
        ) {
            throw new RuntimeException('Public asset directory is unsafe.');
        }
        $relative = ltrim(substr($directory, strlen($root)), '/\\');
        $current = $root;
        foreach (preg_split('#[\\\\/]#', $relative) ?: [] as $segment) {
            if ($segment === '') {
                continue;
            }
            $current .= DIRECTORY_SEPARATOR . $segment;
            if (is_link($current)) {
                throw new RuntimeException('Public asset directory contains a symbolic link.');
            }
        }

        return true;
    }
}
