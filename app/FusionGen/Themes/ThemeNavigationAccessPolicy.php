<?php

namespace FusionGen\Themes;

use CodeIgniter\Database\BaseConnection;
use FusionGen\Authorization\PlacementPermissionResolver;
use FusionGen\Identity\IdentityService;

/** Resolves per-link visibility from direct group permissions. */
final class ThemeNavigationAccessPolicy
{
    private readonly PlacementPermissionResolver $permissions;

    public function __construct(
        BaseConnection $database,
        IdentityService $identity,
        int $guestGroupId,
        int $playerGroupId,
        int $ownerAccountId = 0,
    ) {
        $this->permissions = new PlacementPermissionResolver(
            $database,
            $identity,
            $guestGroupId,
            $playerGroupId,
            $ownerAccountId,
        );
    }

    /** @param array<string, bool> $decisions */
    public function canView(mixed $permission, array $decisions = []): bool
    {
        if (!is_string($permission) || trim($permission) === '') {
            return true;
        }
        $permission = trim($permission);
        if (preg_match('/^[1-9][0-9]{0,9}$/', $permission) !== 1) {
            return false;
        }

        return ($decisions !== [] ? $decisions : $this->canViewMany([$permission]))[$permission]
            ?? false;
    }

    /** @param list<mixed> $permissions @return array<string, bool> */
    public function canViewMany(array $permissions): array
    {
        return $this->permissions->resolve('menu', $permissions);
    }
}
