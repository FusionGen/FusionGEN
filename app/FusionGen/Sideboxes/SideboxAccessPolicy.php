<?php

namespace FusionGen\Sideboxes;

use CodeIgniter\Database\BaseConnection;
use FusionGen\Authorization\PlacementPermissionResolver;
use FusionGen\Identity\IdentityService;

/** Resolves per-placement visibility from direct group permissions. */
final class SideboxAccessPolicy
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
    public function canView(SideboxInstance $sidebox, array $decisions = []): bool
    {
        if ($sidebox->permission === null) {
            return true;
        }
        if (preg_match('/^[1-9][0-9]{0,9}$/', $sidebox->permission) !== 1) {
            return false;
        }

        return ($decisions !== []
            ? $decisions
            : $this->canViewMany([$sidebox]))[$sidebox->permission] ?? false;
    }

    /** @param list<SideboxInstance> $sideboxes @return array<string, bool> */
    public function canViewMany(array $sideboxes): array
    {
        $permissions = array_map(
            static fn (SideboxInstance $sidebox): ?string => $sidebox->permission,
            $sideboxes,
        );

        return $this->permissions->resolve('sidebox', $permissions);
    }
}
