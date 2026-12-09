<?php

namespace FusionGen\Assets;

use FusionGen\Packages\PackageType;
use RuntimeException;

final class AssetUrlGenerator
{
    public function __construct(
        private readonly AssetRegistry $registry,
        private readonly string $baseUrl,
        private readonly ?string $publicAssetsPath = null,
        private readonly ?string $moduleSourceRoot = null,
        private readonly ?string $themeSourceRoot = null,
        private readonly ?AssetMinifier $minifier = null,
    ) {
    }

    public function module(string $slug, string $relativePath): string
    {
        return $this->asset(PackageType::Module, $slug, $relativePath);
    }

    public function theme(string $slug, string $relativePath): string
    {
        return $this->asset(PackageType::Theme, $slug, $relativePath);
    }

    /**
     * Resolves several module assets with a single registry read.
     *
     * @param list<string> $relativePaths
     * @return array<string, string>
     */
    public function moduleAssets(string $slug, array $relativePaths): array
    {
        return $this->packageAssets(PackageType::Module, $slug, $relativePaths);
    }

    /**
     * Resolves several theme assets with a single registry read.
     *
     * @param list<string> $relativePaths
     * @return array<string, string>
     */
    public function themeAssets(string $slug, array $relativePaths): array
    {
        return $this->packageAssets(PackageType::Theme, $slug, $relativePaths);
    }

    /**
     * @param list<string> $relativePaths
     * @return array<string, string>
     */
    private function packageAssets(PackageType $type, string $slug, array $relativePaths): array
    {
        $this->assertSlug($slug);
        foreach ($relativePaths as $relativePath) {
            $this->assertRelativePath($relativePath);
        }

        $records = $this->registry instanceof AssetSubsetRegistry
            ? $this->registry->recordsForPaths($type, $slug, $relativePaths)
            : $this->registry->recordsFor($type, $slug);
        $urls = [];
        foreach ($relativePaths as $relativePath) {
            $record = $records[$relativePath] ?? null;
            if (!$this->isAvailable($record, $type, $slug, $relativePath)) {
                continue;
            }

            $urls[$relativePath] = $this->url($record);
        }

        return $urls;
    }

    public function asset(PackageType $type, string $slug, string $relativePath): string
    {
        $this->assertSlug($slug);
        $this->assertRelativePath($relativePath);
        $records = $this->registry instanceof AssetSubsetRegistry
            ? $this->registry->recordsForPaths($type, $slug, [$relativePath])
            : $this->registry->recordsFor($type, $slug);
        $record = $records[$relativePath] ?? null;

        if (!$this->isAvailable($record, $type, $slug, $relativePath)) {
            throw new RuntimeException('Requested package asset is not published.');
        }

        return $this->url($record);
    }

    private function assertSlug(string $slug): void
    {
        if (!preg_match('/^[a-z][a-z0-9_-]*$/', $slug)) {
            throw new RuntimeException('Package slug is invalid.');
        }
    }

    private function assertRelativePath(string $path): void
    {
        if ($path === '' || str_contains($path, '\\')) {
            throw new RuntimeException('Asset path is invalid.');
        }

        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..' || str_starts_with($segment, '.')) {
                throw new RuntimeException('Asset path is invalid.');
            }
        }
    }

    /** @param array{public_path: string, version: string} $record */
    private function url(array $record): string
    {
        $url = rtrim($this->baseUrl, '/')
            . '/'
            . ltrim($record['public_path'], '/')
            . '?v='
            . rawurlencode($record['version']);

        return $this->minifier?->url($url) ?? $url;
    }

    /** @param array{public_path?: mixed, status?: mixed, mtime?: mixed, size?: mixed}|null $record */
    private function isAvailable(
        ?array $record,
        PackageType $type,
        string $slug,
        string $relativePath,
    ): bool
    {
        if ($record === null || ($record['status'] ?? null) !== 'published') {
            return false;
        }
        if (!$this->sourceIsCurrent($record, $type, $slug, $relativePath)) {
            return false;
        }
        if ($this->publicAssetsPath === null) {
            return true;
        }

        $publicPath = $record['public_path'] ?? null;
        if (!is_string($publicPath) || !str_starts_with($publicPath, 'assets/')) {
            return false;
        }

        $relativePath = substr($publicPath, strlen('assets/'));
        if ($relativePath === false || $relativePath === '') {
            return false;
        }
        foreach (explode('/', $relativePath) as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                return false;
            }
        }

        $path = rtrim($this->publicAssetsPath, '\\/')
            . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);

        return is_file($path)
            && filesize($path) === (int) ($record['size'] ?? -1);
    }

    /** @param array{mtime?: mixed, size?: mixed} $record */
    private function sourceIsCurrent(
        array $record,
        PackageType $type,
        string $slug,
        string $relativePath,
    ): bool {
        $root = $type === PackageType::Module
            ? $this->moduleSourceRoot
            : $this->themeSourceRoot;
        if ($root === null) {
            return true;
        }

        $packageRoot = rtrim($root, '\\/') . DIRECTORY_SEPARATOR . $slug;
        if ($type === PackageType::Theme && preg_match('~^modules/([a-z][a-z0-9_-]*)/(.+)$~', $relativePath, $matches) === 1) {
            $path = $packageRoot . DIRECTORY_SEPARATOR . 'modules' . DIRECTORY_SEPARATOR
                . $matches[1] . DIRECTORY_SEPARATOR . 'Assets' . DIRECTORY_SEPARATOR
                . str_replace('/', DIRECTORY_SEPARATOR, $matches[2]);
        } else {
            $path = $packageRoot . DIRECTORY_SEPARATOR . 'Assets' . DIRECTORY_SEPARATOR
                . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
        }

        return is_file($path)
            && !is_link($path)
            && filemtime($path) === (int) ($record['mtime'] ?? -1)
            && filesize($path) === (int) ($record['size'] ?? -1);
    }
}
