<?php

declare(strict_types=1);

namespace FusionGen\Modules;

use FusionGen\Assets\AssetSynchronizer;
use FusionGen\Localization\ManifestTextResolver;
use FusionGen\Packages\PackageInstallationRepository;
use FusionGen\Packages\PackageInstallationState;
use FusionGen\Packages\PackageType;
use FusionGen\Packages\PlatformRequirementChecker;
use FusionGen\Packages\PlatformRequirementException;
use RuntimeException;
use Throwable;

final class ModuleManager
{
    public function __construct(
        private readonly ModuleDiscovery $discovery,
        private readonly PackageInstallationRepository $installations,
        private readonly AssetSynchronizer $assets,
        private readonly ModuleMigrationManager $migrations,
        private readonly string $lockPath,
        private readonly PlatformRequirementChecker $platform,
    ) {
    }

    /**
     * @return list<array{
     *     slug: string,
     *     name: string,
     *     version: string,
     *     description: string,
     *     state: string,
     *     requires: list<array{slug: string, constraint: string, version: string, status: string}>,
     *     required_by: list<string>,
     *     migrations: array{available: int, applied: int, pending: int, missing: int}
     * }>
     */
    public function available(string $locale = 'en'): array
    {
        $records = $this->installations->recordsFor(PackageType::Module);

        $indexed = $this->indexDiscoveredModules();
        $graph = new ModuleDependencyGraph($indexed);
        $migrationStatuses = $this->migrations->statuses(array_map(
            static fn (array $module): string => $module['path'],
            $indexed,
        ));

        return array_map(function (array $module) use (
            $records,
            $locale,
            $indexed,
            $graph,
            $migrationStatuses,
        ): array {
            $slug = $module['slug'];
            $manifest = $module['manifest'];
            $platformFailures = $this->platform->failures($manifest);
            $requires = [];
            foreach ($graph->requirements($slug) as $dependency => $constraint) {
                $dependencyModule = $indexed[$dependency] ?? null;
                $version = is_array($dependencyModule)
                    ? (string) ($dependencyModule['manifest']['version'] ?? '')
                    : '';
                $status = 'missing';
                if ($dependencyModule !== null) {
                    $status = ModuleDependencyGraph::accepts($version, $constraint)
                        ? (string) ($records[$dependency]['state'] ?? PackageInstallationState::Discovered->value)
                        : 'incompatible';
                }
                $requires[] = [
                    'slug' => $dependency,
                    'constraint' => $constraint,
                    'version' => $version,
                    'status' => $status,
                ];
            }

            return [
                'slug' => $slug,
                'name' => ManifestTextResolver::resolve(
                    $manifest['name'] ?? null,
                    $slug,
                    $module['path'],
                    $locale,
                ),
                'version' => (string) ($manifest['version'] ?? ''),
                'description' => ManifestTextResolver::resolve(
                    $manifest['description'] ?? null,
                    '',
                    $module['path'],
                    $locale,
                ),
                'state' => (string) ($records[$slug]['state'] ?? PackageInstallationState::Discovered->value),
                'requires' => $requires,
                'required_by' => $graph->enabledDependents($slug, $records),
                'migrations' => $migrationStatuses[$slug],
                'platform_failures' => $platformFailures,
            ];
        }, $this->discovery->discover());
    }

    /**
     * Records discovered packages and marks previously installed packages as
     * orphaned when their source directory has disappeared. It never deletes
     * package permissions, group grants or business data.
     *
     * @return array{discovered: int, orphaned: int}
     */
    public function reconcile(): array
    {
        $lock = $this->lock();
        try {
            return $this->reconcileUnlocked();
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /** @return array{discovered: int, orphaned: int} */
    private function reconcileUnlocked(): array
    {
        $discovered = $this->indexDiscoveredModules();
        foreach ($discovered as $slug => $module) {
            $this->installations->markDiscovered(PackageType::Module, $slug, $module['manifest_hash']);
        }

        $orphaned = 0;
        foreach ($this->installations->recordsFor(PackageType::Module) as $slug => $record) {
            if (isset($discovered[$slug]) || $record['state'] === PackageInstallationState::Orphaned->value) {
                continue;
            }

            $this->installations->changeState(PackageType::Module, $slug, PackageInstallationState::Orphaned);
            $this->assets->removePublishedAssets(PackageType::Module, $slug);
            $orphaned++;
        }

        $records = $this->installations->recordsFor(PackageType::Module);
        $graph = new ModuleDependencyGraph($discovered);
        $migrationStatuses = $this->migrations->statuses(array_map(
            static fn (array $module): string => $module['path'],
            $discovered,
        ));
        foreach (array_keys($discovered) as $slug) {
            $essential = EssentialModules::contains($slug);
            if (
                !$essential
                && ($records[$slug]['state'] ?? null) !== PackageInstallationState::Enabled->value
            ) {
                continue;
            }

            try {
                $this->platform->assertCompatible($slug, $discovered[$slug]['manifest']);
            } catch (PlatformRequirementException $exception) {
                if ($essential) {
                    throw $exception;
                }

                $this->installations->changeState(
                    PackageType::Module,
                    $slug,
                    PackageInstallationState::Disabled,
                );
                $this->assets->removePublishedAssets(PackageType::Module, $slug);
                log_message('error', 'Enabled module was disabled because its platform requirements failed: {message}', [
                    'message' => $exception->getMessage(),
                ]);
                $records = $this->installations->recordsFor(PackageType::Module);

                continue;
            }

            try {
                $activationOrder = $graph->activationOrder($slug);
            } catch (ModuleDependencyException $exception) {
                if ($essential) {
                    throw $exception;
                }

                $this->installations->changeState(
                    PackageType::Module,
                    $slug,
                    PackageInstallationState::Disabled,
                );
                $this->assets->removePublishedAssets(PackageType::Module, $slug);
                log_message('error', 'Enabled module was disabled because its dependencies are invalid: {message}', [
                    'message' => $exception->getMessage(),
                ]);
                $records = $this->installations->recordsFor(PackageType::Module);

                continue;
            }

            $requiresActivation = false;
            foreach ($activationOrder as $dependency) {
                if (($records[$dependency]['state'] ?? null) !== PackageInstallationState::Enabled->value) {
                    $requiresActivation = true;
                    break;
                }
            }
            $migrationStatus = $migrationStatuses[$slug];
            if (
                !$requiresActivation
                && $migrationStatus['pending'] === 0
                && $migrationStatus['missing'] === 0
            ) {
                continue;
            }

            try {
                $this->enableUnlocked($slug);
            } catch (Throwable $exception) {
                if ($essential) {
                    throw $exception;
                }

                $this->installations->changeState(
                    PackageType::Module,
                    $slug,
                    PackageInstallationState::Disabled,
                );
                $this->assets->removePublishedAssets(PackageType::Module, $slug);
                log_message('error', 'Enabled module was disabled after lifecycle reconciliation failed: {type}', [
                    'type' => $exception::class,
                ]);
            }
            $records = $this->installations->recordsFor(PackageType::Module);
        }
        $this->disableUnsatisfiedDependents($discovered, $graph);

        return ['discovered' => count($discovered), 'orphaned' => $orphaned];
    }

    /** @return array{copied: int, unchanged: int, removed: int, migrations: int} */
    public function enable(string $slug): array
    {
        $lock = $this->lock();
        try {
            return $this->enableUnlocked($slug);
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /** @return array{copied: int, unchanged: int, removed: int, migrations: int} */
    private function enableUnlocked(string $slug): array
    {
        $modules = $this->indexDiscoveredModules();
        $this->assertModuleExists($slug, $modules);
        $order = (new ModuleDependencyGraph($modules))->activationOrder($slug);
        $records = $this->installations->recordsFor(PackageType::Module);
        $changed = [];
        $migrationBatches = [];
        $result = ['copied' => 0, 'unchanged' => 0, 'removed' => 0, 'migrations' => 0];

        try {
            foreach ($order as $dependency) {
                $module = $modules[$dependency];
                $this->platform->assertCompatible($dependency, $module['manifest']);
                $this->installations->markDiscovered(
                    PackageType::Module,
                    $dependency,
                    $module['manifest_hash'],
                );
                $migrationBatch = $this->migrations->apply(
                    $dependency,
                    $module['path'],
                );
                $migrationBatches[] = $migrationBatch;
                $result['migrations'] += $migrationBatch->count();
                if (
                    $dependency !== $slug
                    && ($records[$dependency]['state'] ?? null) === PackageInstallationState::Enabled->value
                ) {
                    continue;
                }

                $sync = $this->assets->sync(
                    PackageType::Module,
                    $dependency,
                    $module['path'] . DIRECTORY_SEPARATOR . 'Assets',
                );
                foreach (['copied', 'unchanged', 'removed'] as $key) {
                    $count = $result[$key];
                    $result[$key] = $count + $sync[$key];
                }
                if (($records[$dependency]['state'] ?? null) !== PackageInstallationState::Enabled->value) {
                    $changed[] = $dependency;
                    $this->installations->changeState(
                        PackageType::Module,
                        $dependency,
                        PackageInstallationState::Enabled,
                    );
                }
            }
        } catch (Throwable $exception) {
            foreach (array_reverse($changed) as $dependency) {
                $this->installations->changeState(
                    PackageType::Module,
                    $dependency,
                    PackageInstallationState::Disabled,
                );
                $this->assets->removePublishedAssets(PackageType::Module, $dependency);
            }

            try {
                foreach (array_reverse($migrationBatches) as $batch) {
                    $this->migrations->rollback($batch);
                }
            } catch (Throwable $rollbackException) {
                log_message('critical', 'Module activation migration rollback failed: {type}', [
                    'type' => $rollbackException::class,
                ]);

                throw new RuntimeException(
                    'Module activation failed and its database rollback was incomplete.',
                    0,
                    $rollbackException,
                );
            }

            throw $exception;
        }

        return $result;
    }

    /** @return array{copied: int, unchanged: int, removed: int} */
    public function disable(string $slug): array
    {
        $lock = $this->lock();
        try {
            return $this->disableUnlocked($slug);
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /** @return array{copied: int, unchanged: int, removed: int} */
    private function disableUnlocked(string $slug): array
    {
        if (EssentialModules::contains($slug)) {
            throw new RuntimeException('Essential modules cannot be disabled.');
        }

        $dependents = $this->enabledDependents($slug);
        if ($dependents !== []) {
            throw ModuleDependencyException::requiredBy($slug, $dependents);
        }

        $this->installations->changeState(PackageType::Module, $slug, PackageInstallationState::Disabled);

        return $this->assets->removePublishedAssets(PackageType::Module, $slug);
    }

    /** @return array{copied: int, unchanged: int, removed: int, migrations: int} */
    public function uninstall(string $slug): array
    {
        $lock = $this->lock();
        try {
            if (EssentialModules::contains($slug)) {
                throw new RuntimeException('Essential modules cannot be uninstalled.');
            }

            $module = $this->module($slug);
            $record = $this->installations->recordsFor(PackageType::Module)[$slug] ?? null;
            if (($record['state'] ?? null) === PackageInstallationState::Enabled->value) {
                throw new RuntimeException('Disable the module before uninstalling its data.');
            }
            $dependents = $this->enabledDependents($slug);
            if ($dependents !== []) {
                throw ModuleDependencyException::requiredBy($slug, $dependents);
            }

            $migrationCount = $this->migrations->uninstall($slug, $module['path']);
            $assets = $this->assets->removePublishedAssets(PackageType::Module, $slug);
            $this->installations->changeState(
                PackageType::Module,
                $slug,
                PackageInstallationState::Uninstalled,
            );

            return $assets + ['migrations' => $migrationCount];
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /** @return list<string> */
    public function enabledDependents(string $slug): array
    {
        $modules = $this->indexDiscoveredModules();
        $this->assertModuleExists($slug, $modules);

        return (new ModuleDependencyGraph($modules))->enabledDependents(
            $slug,
            $this->installations->recordsFor(PackageType::Module),
        );
    }

    /** @return array{copied: int, unchanged: int, removed: int} */
    public function syncEnabled(string $slug): array
    {
        $lock = $this->lock();
        try {
            $record = $this->installations->recordsFor(PackageType::Module)[$slug] ?? null;
            if (($record['state'] ?? null) !== PackageInstallationState::Enabled->value) {
                throw new RuntimeException('Only an enabled module may publish runtime assets.');
            }

            $module = $this->module($slug);
            $result = $this->assets->sync(
                PackageType::Module,
                $slug,
                $module['path'] . DIRECTORY_SEPARATOR . 'Assets',
            );
            $this->installations->markDiscovered(
                PackageType::Module,
                $slug,
                $module['manifest_hash'],
            );

            return $result;
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /**
     * @return array<string, array{
     *     path: string,
     *     manifest_hash: string,
     *     manifest: array<string, mixed>
     * }>
     */
    private function indexDiscoveredModules(): array
    {
        $modules = [];
        foreach ($this->discovery->discover() as $module) {
            $modules[$module['slug']] = [
                'path' => $module['path'],
                'manifest_hash' => hash('sha256', json_encode($module['manifest'], JSON_THROW_ON_ERROR)),
                'manifest' => $module['manifest'],
            ];
        }

        return $modules;
    }

    /** @return array{path: string, manifest_hash: string, manifest: array<string, mixed>} */
    private function module(string $slug): array
    {
        if (!preg_match('/^[a-z][a-z0-9_-]*$/', $slug)) {
            throw new RuntimeException('Module slug is invalid.');
        }

        $modules = $this->indexDiscoveredModules();
        if (!isset($modules[$slug])) {
            throw new RuntimeException('Module does not exist or has an invalid manifest.');
        }

        return $modules[$slug];
    }

    /**
     * @param array<string, array{
     *     path: string,
     *     manifest_hash: string,
     *     manifest: array<string, mixed>
     * }> $modules
     */
    private function assertModuleExists(string $slug, array $modules): void
    {
        if (!preg_match('/^[a-z][a-z0-9_-]*$/', $slug) || !isset($modules[$slug])) {
            throw new RuntimeException('Module does not exist or has an invalid manifest.');
        }
    }

    /**
     * @param array<string, array{
     *     path: string,
     *     manifest_hash: string,
     *     manifest: array<string, mixed>
     * }> $modules
     */
    private function disableUnsatisfiedDependents(
        array $modules,
        ModuleDependencyGraph $graph,
    ): void {
        do {
            $changed = false;
            $records = $this->installations->recordsFor(PackageType::Module);
            foreach (array_keys($modules) as $slug) {
                if (($records[$slug]['state'] ?? null) !== PackageInstallationState::Enabled->value) {
                    continue;
                }
                foreach (array_keys($graph->requirements($slug)) as $dependency) {
                    if (($records[$dependency]['state'] ?? null) === PackageInstallationState::Enabled->value) {
                        continue;
                    }
                    if (EssentialModules::contains($slug)) {
                        throw new RuntimeException(sprintf(
                            'Essential module "%s" has an inactive dependency.',
                            $slug,
                        ));
                    }

                    $this->installations->changeState(
                        PackageType::Module,
                        $slug,
                        PackageInstallationState::Disabled,
                    );
                    $this->assets->removePublishedAssets(PackageType::Module, $slug);
                    log_message('error', 'Module {module} was disabled because dependency {dependency} is inactive.', [
                        'module' => $slug,
                        'dependency' => $dependency,
                    ]);
                    $changed = true;
                    break;
                }
            }
        } while ($changed);
    }

    /** @return resource */
    private function lock()
    {
        $directory = dirname($this->lockPath);
        if (
            (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory))
            || is_link($directory)
            || is_link($this->lockPath)
        ) {
            throw new RuntimeException('The module lifecycle lock path is unsafe.');
        }

        $lock = fopen($this->lockPath, 'c+b');
        if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
            if (is_resource($lock)) {
                fclose($lock);
            }

            throw new RuntimeException('Another module lifecycle operation is already running.');
        }
        @chmod($this->lockPath, 0600);

        return $lock;
    }
}
