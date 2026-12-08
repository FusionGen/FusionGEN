<?php

declare(strict_types=1);

namespace FusionGen\Modules;

use FusionGen\Authorization\AuthorizationService;
use FusionGen\Authorization\Permission;
use Throwable;

/** Presentation guard using the same state and ACL as routes, never a second manifest cache. */
final class ModuleAvailability
{
    public function __construct(
        private readonly ModuleRuntimeRegistry $runtime,
        private readonly AuthorizationService $authorization,
    ) {
    }

    public function canAccess(string $module, string $permission = 'view'): bool
    {
        if (preg_match('/^[a-z][a-z0-9_-]*$/D', $module) !== 1) {
            return false;
        }

        try {
            return $this->runtime->isEnabled($module)
                && $this->authorization->isGranted(new Permission($module, $permission));
        } catch (Throwable) {
            // A missing installation/ACL schema must not expose a broken link.
            return false;
        }
    }
}
