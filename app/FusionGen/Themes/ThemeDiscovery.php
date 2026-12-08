<?php

declare(strict_types=1);

namespace FusionGen\Themes;

use DirectoryIterator;
use FusionGen\Packages\ManifestValidator;
use FusionGen\Packages\PackageDiscoveryCache;
use FusionGen\Packages\PackageType;
use InvalidArgumentException;
use JsonException;
use RuntimeException;
use Throwable;

/**
 * Discovers future CI4 themes without loading package PHP or changing state.
 */
final class ThemeDiscovery
{
    private const CACHE_KEY = 'theme_discovery_v1';
    private const MAX_MANIFEST_BYTES = 65_536;

    /** @var list<array{slug: string, path: string, manifest: array<string, mixed>}>|null */
    private ?array $themes = null;

    public function __construct(
        private readonly string $themesRoot,
        private readonly ManifestValidator $manifestValidator,
        private readonly ?PackageDiscoveryCache $persistentCache = null,
    ) {
    }

    /**
     * @return list<array{slug: string, path: string, manifest: array<string, mixed>}>
     */
    public function discover(): array
    {
        if ($this->themes !== null) {
            return $this->themes;
        }

        $root = realpath($this->themesRoot);
        if ($root === false || !is_dir($root)) {
            return [];
        }

        $cached = $this->persistentCache?->load(
            self::CACHE_KEY,
            $root,
            PackageType::Theme,
        );
        if ($cached !== null) {
            return $this->themes = $cached;
        }

        $themes = [];
        foreach (new DirectoryIterator($root) as $entry) {
            if ($entry->isDot() || !$entry->isDir() || $entry->isLink()) {
                continue;
            }

            $slug = $entry->getFilename();
            if (!preg_match('/^[a-z][a-z0-9_-]*$/', $slug)) {
                continue;
            }

            $path = $entry->getRealPath();
            if ($path === false || !str_starts_with($path . DIRECTORY_SEPARATOR, $root . DIRECTORY_SEPARATOR)) {
                throw new RuntimeException('Theme path escaped the themes root.');
            }

            $manifestPath = $path . DIRECTORY_SEPARATOR . 'manifest.json';
            if (!is_file($manifestPath) || is_link($manifestPath)) {
                continue;
            }

            try {
                $size = filesize($manifestPath);
            } catch (Throwable) {
                $size = false;
            }
            if (!is_int($size) || $size < 2 || $size > self::MAX_MANIFEST_BYTES) {
                $this->reportInvalidManifest($slug);

                continue;
            }
            try {
                $source = file_get_contents($manifestPath);
            } catch (Throwable) {
                $source = false;
            }
            if ($source === false) {
                $this->reportInvalidManifest($slug);

                continue;
            }
            try {
                $manifest = json_decode($source, true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                $this->reportInvalidManifest($slug);

                continue;
            }
            if (!is_array($manifest)) {
                $this->reportInvalidManifest($slug);

                continue;
            }

            try {
                $this->manifestValidator->validate(PackageType::Theme, $slug, $manifest);
            } catch (InvalidArgumentException) {
                $this->reportInvalidManifest($slug);

                continue;
            }

            $themes[] = ['slug' => $slug, 'path' => $path, 'manifest' => $manifest];
        }

        usort($themes, static fn (array $left, array $right): int => $left['slug'] <=> $right['slug']);

        $this->persistentCache?->save(
            self::CACHE_KEY,
            $root,
            PackageType::Theme,
            $themes,
        );

        return $this->themes = $themes;
    }

    public function clearCache(): void
    {
        $this->themes = null;
        $this->persistentCache?->delete(
            self::CACHE_KEY,
            $this->themesRoot,
            PackageType::Theme,
        );
    }

    private function reportInvalidManifest(string $slug): void
    {
        if (!function_exists('log_message')) {
            return;
        }

        log_message(
            'error',
            'Theme manifest "{theme}" is unreadable or invalid; the theme was skipped.',
            ['theme' => $slug],
        );
    }
}
