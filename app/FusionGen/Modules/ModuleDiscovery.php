<?php

declare(strict_types=1);

namespace FusionGen\Modules;

use DirectoryIterator;
use FusionGen\Packages\ManifestValidator;
use FusionGen\Packages\PackageDiscoveryCache;
use FusionGen\Packages\PackageType;
use InvalidArgumentException;
use JsonException;
use RuntimeException;
use Throwable;

/** Discovers native CI4 modules without loading package PHP or changing state. */
final class ModuleDiscovery
{
    private const CACHE_KEY = 'module_discovery_v1';
    private const MAX_MANIFEST_BYTES = 65_536;

    /** @var list<array{slug: string, path: string, manifest: array<string, mixed>}>|null */
    private ?array $modules = null;

    public function __construct(
        private readonly string $modulesRoot,
        private readonly ManifestValidator $manifestValidator,
        private readonly ?PackageDiscoveryCache $persistentCache = null,
    ) {
    }

    /**
     * @return list<array{slug: string, path: string, manifest: array<string, mixed>}>
     */
    public function discover(): array
    {
        if ($this->modules !== null) {
            return $this->modules;
        }

        $root = realpath($this->modulesRoot);
        if ($root === false || !is_dir($root)) {
            return [];
        }

        $cached = $this->persistentCache?->load(
            self::CACHE_KEY,
            $root,
            PackageType::Module,
        );
        if ($cached !== null) {
            return $this->modules = $cached;
        }

        $modules = [];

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
                throw new RuntimeException('Module path escaped the modules root.');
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
                $this->manifestValidator->validate(PackageType::Module, $slug, $manifest);
            } catch (InvalidArgumentException) {
                $this->reportInvalidManifest($slug);

                continue;
            }

            $modules[] = ['slug' => $slug, 'path' => $path, 'manifest' => $manifest];
        }

        usort($modules, static fn (array $left, array $right): int => $left['slug'] <=> $right['slug']);

        $this->persistentCache?->save(
            self::CACHE_KEY,
            $root,
            PackageType::Module,
            $modules,
        );

        return $this->modules = $modules;
    }

    public function clearCache(): void
    {
        $this->modules = null;
        $this->persistentCache?->delete(
            self::CACHE_KEY,
            $this->modulesRoot,
            PackageType::Module,
        );
    }

    private function reportInvalidManifest(string $slug): void
    {
        if (!function_exists('log_message')) {
            return;
        }

        log_message(
            'error',
            'Module manifest "{module}" is unreadable or invalid; the module was skipped.',
            ['module' => $slug],
        );
    }
}
