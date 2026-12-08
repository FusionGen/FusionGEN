<?php

namespace FusionGen\Themes;

use FusionGen\Assets\AssetSynchronizer;
use FusionGen\Localization\ManifestTextResolver;
use FusionGen\Packages\PackageInstallationRepository;
use FusionGen\Packages\PackageInstallationState;
use FusionGen\Packages\PackageType;
use RuntimeException;
use Throwable;

final class ThemeManager
{
    public function __construct(
        private readonly ThemeDiscovery $discovery,
        private readonly PackageInstallationRepository $installations,
        private readonly AssetSynchronizer $assets,
        private readonly string $frontendTheme = '',
        private readonly string $adminTheme = '',
    ) {
    }

    /**
     * @return list<array{slug: string, name: string, version: string, description: string, area: string, state: string}>
     */
    public function available(string $locale = 'en'): array
    {
        $records = $this->installations->recordsFor(PackageType::Theme);

        return array_map(static function (array $theme) use ($records, $locale): array {
            $slug = $theme['slug'];
            $manifest = $theme['manifest'];

            return [
                'slug' => $slug,
                'name' => ManifestTextResolver::resolve(
                    $manifest['name'] ?? null,
                    $slug,
                    $theme['path'],
                    $locale,
                ),
                'version' => (string) ($manifest['version'] ?? ''),
                'description' => ManifestTextResolver::resolve(
                    $manifest['description'] ?? null,
                    '',
                    $theme['path'],
                    $locale,
                ),
                'area' => ThemeArea::fromManifest($manifest)->value,
                'state' => (string) ($records[$slug]['state'] ?? PackageInstallationState::Discovered->value),
            ];
        }, $this->discovery->discover());
    }

    /** @return array{discovered: int, orphaned: int} */
    public function reconcile(): array
    {
        $discovered = $this->indexDiscoveredThemes();
        foreach ($discovered as $slug => $theme) {
            $this->installations->markDiscovered(PackageType::Theme, $slug, $theme['manifest_hash']);
        }

        $orphaned = 0;
        foreach ($this->installations->recordsFor(PackageType::Theme) as $slug => $record) {
            if (isset($discovered[$slug]) || $record['state'] === PackageInstallationState::Orphaned->value) {
                continue;
            }

            $this->installations->changeState(PackageType::Theme, $slug, PackageInstallationState::Orphaned);
            $this->assets->removePublishedAssets(PackageType::Theme, $slug);
            $orphaned++;
        }

        return ['discovered' => count($discovered), 'orphaned' => $orphaned];
    }

    /** @return array{copied: int, unchanged: int, removed: int} */
    public function enable(string $slug): array
    {
        $theme = $this->theme($slug);
        $this->installations->markDiscovered(PackageType::Theme, $slug, $theme['manifest_hash']);
        $result = $this->assets->sync(
            PackageType::Theme,
            $slug,
            $theme['path'] . DIRECTORY_SEPARATOR . 'Assets',
            $this->moduleAssetRoots($theme['path']),
        );
        $this->installations->changeState(PackageType::Theme, $slug, PackageInstallationState::Enabled);

        $themes = $this->indexDiscoveredThemes();
        foreach ($this->installations->recordsFor(PackageType::Theme) as $installedSlug => $record) {
            if ($installedSlug === $slug || $record['state'] !== PackageInstallationState::Enabled->value) {
                continue;
            }
            $installedTheme = $themes[$installedSlug] ?? null;
            if ($installedTheme !== null && $installedTheme['area'] === $theme['area']) {
                $this->disable($installedSlug);
            }
        }

        return $result;
    }

    /** @return array{slug: string, path: string}|null */
    public function active(ThemeArea $area): ?array
    {
        $themes = $this->indexDiscoveredThemes();
        $records = $this->installations->recordsFor(PackageType::Theme);
        if ($this->hasMissingEnabledTheme($themes, $records)) {
            $this->reconcile();
            $records = $this->installations->recordsFor(PackageType::Theme);
        }
        $configuredSlug = $area === ThemeArea::Frontend
            ? $this->frontendTheme
            : $this->adminTheme;
        if ($configuredSlug !== '') {
            $configuredTheme = $themes[$configuredSlug] ?? null;
            if ($configuredTheme === null || $configuredTheme['area'] !== $area) {
                log_message('warning', 'Configured {area} theme "{theme}" is unavailable.', [
                    'area' => $area->value,
                    'theme' => $configuredSlug,
                ]);
            } else {
                try {
                    $record = $records[$configuredSlug] ?? null;
                    if (($record['state'] ?? null) !== PackageInstallationState::Enabled->value) {
                        $this->enable($configuredSlug);
                    } elseif (
                        !hash_equals(
                            (string) ($record['manifest_hash'] ?? ''),
                            $configuredTheme['manifest_hash'],
                        )
                    ) {
                        $this->syncEnabled($configuredSlug);
                    }

                    return ['slug' => $configuredSlug, 'path' => $configuredTheme['path']];
                } catch (Throwable $exception) {
                    log_message('error', 'Configured {area} theme "{theme}" could not be activated: {message}', [
                        'area' => $area->value,
                        'theme' => $configuredSlug,
                        'message' => $exception->getMessage(),
                    ]);
                }
            }
        }

        foreach ($themes as $slug => $theme) {
            $record = $records[$slug] ?? null;
            if (
                $theme['area'] !== $area
                || ($record['state'] ?? null) !== PackageInstallationState::Enabled->value
            ) {
                continue;
            }
            if (!hash_equals((string) ($record['manifest_hash'] ?? ''), $theme['manifest_hash'])) {
                $this->syncEnabled($slug);
            }

            return ['slug' => $slug, 'path' => $theme['path']];
        }

        $fallbackSlug = $area === ThemeArea::Frontend ? 'default' : 'admin';
        $fallbackTheme = $themes[$fallbackSlug] ?? null;
        if ($fallbackTheme === null || $fallbackTheme['area'] !== $area) {
            return null;
        }

        try {
            $this->enable($fallbackSlug);

            return ['slug' => $fallbackSlug, 'path' => $fallbackTheme['path']];
        } catch (Throwable $exception) {
            log_message('error', 'Fallback {area} theme "{theme}" could not be activated: {message}', [
                'area' => $area->value,
                'theme' => $fallbackSlug,
                'message' => $exception->getMessage(),
            ]);
        }

        return null;
    }

    /** @return array{copied: int, unchanged: int, removed: int} */
    public function disable(string $slug): array
    {
        $this->installations->changeState(PackageType::Theme, $slug, PackageInstallationState::Disabled);

        return $this->assets->removePublishedAssets(PackageType::Theme, $slug);
    }

    /** @return array{copied: int, unchanged: int, removed: int} */
    public function syncEnabled(string $slug): array
    {
        $record = $this->installations->recordsFor(PackageType::Theme)[$slug] ?? null;
        if (($record['state'] ?? null) !== PackageInstallationState::Enabled->value) {
            throw new RuntimeException('Only the enabled theme may publish runtime assets.');
        }

        $theme = $this->theme($slug);
        $result = $this->assets->sync(
            PackageType::Theme,
            $slug,
            $theme['path'] . DIRECTORY_SEPARATOR . 'Assets',
            $this->moduleAssetRoots($theme['path']),
        );
        $this->installations->markDiscovered(PackageType::Theme, $slug, $theme['manifest_hash']);

        return $result;
    }

    /** @return array<string, string> */
    private function moduleAssetRoots(string $themePath): array
    {
        $modulesPath = $themePath . DIRECTORY_SEPARATOR . 'modules';
        if (!is_dir($modulesPath) || is_link($modulesPath)) {
            return [];
        }

        $roots = [];
        foreach (new \DirectoryIterator($modulesPath) as $module) {
            if (!$module->isDir() || $module->isDot() || $module->isLink()) {
                continue;
            }
            $name = $module->getFilename();
            if (preg_match('/^[a-z][a-z0-9_-]*$/', $name) !== 1) {
                continue;
            }
            $assets = $module->getPathname() . DIRECTORY_SEPARATOR . 'Assets';
            if (is_dir($assets)) {
                $roots['modules/' . $name] = $assets;
            }
        }

        return $roots;
    }

    /** @return array<string, array{path: string, manifest_hash: string, area: ThemeArea}> */
    private function indexDiscoveredThemes(): array
    {
        $themes = [];
        foreach ($this->discovery->discover() as $theme) {
            $themes[$theme['slug']] = [
                'path' => $theme['path'],
                'manifest_hash' => hash('sha256', json_encode($theme['manifest'], JSON_THROW_ON_ERROR)),
                'area' => ThemeArea::fromManifest($theme['manifest']),
            ];
        }

        return $themes;
    }

    /**
     * @param array<string, array{path: string, manifest_hash: string, area: ThemeArea}> $themes
     * @param array<string, array<string, mixed>> $records
     */
    private function hasMissingEnabledTheme(array $themes, array $records): bool
    {
        foreach ($records as $slug => $record) {
            if (
                ($record['state'] ?? null) === PackageInstallationState::Enabled->value
                && !isset($themes[$slug])
            ) {
                return true;
            }
        }

        return false;
    }

    /** @return array{path: string, manifest_hash: string, area: ThemeArea} */
    private function theme(string $slug): array
    {
        if (!preg_match('/^[a-z][a-z0-9_-]*$/', $slug)) {
            throw new RuntimeException('Theme slug is invalid.');
        }

        $themes = $this->indexDiscoveredThemes();
        if (!isset($themes[$slug])) {
            throw new RuntimeException('Theme does not exist or has an invalid manifest.');
        }

        return $themes[$slug];
    }

}
