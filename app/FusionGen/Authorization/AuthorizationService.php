<?php

namespace FusionGen\Authorization;

use FusionGen\Identity\IdentityService;

/** Deny-by-default authorization with manifest defaults and explicit native grants. */
final class AuthorizationService
{
    public function __construct(
        private readonly IdentityService $identity,
        private readonly PermissionDefinitionReader $definitions,
        private readonly PermissionGrantReader $grants,
        private readonly int $ownerAccountId = 0,
    ) {
    }

    public function isGranted(Permission $permission): bool
    {
        $definition = $this->definitions->find($permission);
        if ($definition === null) {
            return false;
        }

        $principal = $this->identity->current();
        if ($principal === null) {
            return $this->grants->grantFor(0, $permission) ?? $definition->defaultGranted;
        }

        if ($principal->accountId === $this->ownerAccountId) {
            return true;
        }

        return $this->grants->grantFor($principal->accountId, $permission) ?? $definition->defaultGranted;
    }
}
