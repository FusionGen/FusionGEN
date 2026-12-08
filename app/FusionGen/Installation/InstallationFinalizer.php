<?php

declare(strict_types=1);

namespace FusionGen\Installation;

use FusionGen\Modules\ModuleDiscovery;
use FusionGen\Modules\ModuleManager;
use FusionGen\Themes\ThemeManager;

/** Activates valid native modules and locks installation only after all work succeeds. */
final class InstallationFinalizer
{
    public function __construct(
        private readonly InstallationState $state,
        private readonly ModuleDiscovery $modules,
        private readonly ModuleManager $moduleManager,
        private readonly ThemeManager $themes,
        private readonly OwnerPermissionBootstrapper $ownerPermissions,
        private readonly CmsSchemaVerifier $schema,
    ) {
    }

    public function finalize(int $ownerAccountId): void
    {
        $this->moduleManager->reconcile();
        foreach ($this->modules->discover() as $module) {
            $this->moduleManager->enable($module['slug']);
        }
        $this->schema->verifyComplete();
        $this->themes->reconcile();
        $availableThemes = array_column($this->themes->available(), 'slug');
        if (in_array('default', $availableThemes, true)) {
            $this->themes->enable('default');
        }
        if (in_array('admin', $availableThemes, true)) {
            $this->themes->enable('admin');
        }
        $this->ownerPermissions->grantAll($ownerAccountId);
        $this->state->markInstalled();
    }
}
