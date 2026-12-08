<?php

namespace FusionGen\Authorization;

final class PermissionDefinition
{
    public function __construct(
        public readonly Permission $permission,
        public readonly bool $defaultGranted,
    ) {
    }
}
