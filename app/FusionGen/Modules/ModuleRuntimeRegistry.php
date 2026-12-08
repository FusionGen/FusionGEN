<?php

declare(strict_types=1);

namespace FusionGen\Modules;

use FusionGen\Packages\PackageInstallationReader;
use FusionGen\Packages\PackageInstallationState;
use FusionGen\Packages\PackageType;

/** Resolves dependency-safe module state once for the current request. */
final class ModuleRuntimeRegistry
{
    /** @var list<array{slug: string, path: string, manifest: array<string, mixed>}>|null */
    private ?array $enabled = null;

    /** @var list<array{slug: string, path: string, manifest: array<string, mixed>}>|null */
    private ?array $bootable = null;

    /** @var array<string, true> */
    private array $enabledSlugs = [];

    /** @var array<string, true> */
    private array $bootableSlugs = [];

    /** @var list<string> */
    private array $bootFailures = [];

    public function __construct(
        private readonly ModuleDiscovery $discovery,
        private readonly PackageInstallationReader $installations,
    ) {
    }

    /** @return list<array{slug: string, path: string, manifest: array<string, mixed>}> */
    public function enabled(): array
    {
        $this->resolve();

        return $this->enabled ?? [];
    }

    /**
     * Includes essential boot modules even while their installation record is
     * unavailable, matching the router and autoloader bootstrap behavior.
     *
     * @return list<array{slug: string, path: string, manifest: array<string, mixed>}>
     */
    public function bootable(): array
    {
        $this->resolve();

        return $this->bootable ?? [];
    }

    /** @return array<string, true> */
    public function enabledSlugs(): array
    {
        $this->resolve();

        return $this->enabledSlugs;
    }

    public function isEnabled(string $slug): bool
    {
        $this->resolve();

        return isset($this->enabledSlugs[$slug]);
    }

    public function isBootable(string $slug): bool
    {
        $this->resolve();

        return isset($this->bootableSlugs[$slug]);
    }

    /** @return list<string> */
    public function bootFailures(): array
    {
        $this->resolve();

        return $this->bootFailures;
    }

    public function clearCache(): void
    {
        $this->enabled = null;
        $this->bootable = null;
        $this->enabledSlugs = [];
        $this->bootableSlugs = [];
        $this->bootFailures = [];
    }

    private function resolve(): void
    {
        if ($this->enabled !== null && $this->bootable !== null) {
            return;
        }

        $modules = $this->discovery->discover();
        $records = $this->installations->recordsFor(PackageType::Module);
        $graph = ModuleDependencyGraph::fromDiscovered($modules);
        $enabled = [];
        $bootable = [];
        $enabledSlugs = [];
        $bootableSlugs = [];
        $bootFailures = [];

        foreach ($modules as $module) {
            $slug = $module['slug'];
            $installed = ($records[$slug]['state'] ?? null)
                === PackageInstallationState::Enabled->value;
            $essential = EssentialModules::contains($slug);
            if (!$installed && !$essential) {
                continue;
            }

            if (!$graph->runtimeDependenciesSatisfied($slug, $records)) {
                $bootFailures[] = $slug;

                continue;
            }

            if ($installed) {
                $enabled[] = $module;
                $enabledSlugs[$slug] = true;
            }
            $bootable[] = $module;
            $bootableSlugs[$slug] = true;
        }

        $this->enabled = $enabled;
        $this->bootable = $bootable;
        $this->enabledSlugs = $enabledSlugs;
        $this->bootableSlugs = $bootableSlugs;
        $this->bootFailures = $bootFailures;
    }
}
