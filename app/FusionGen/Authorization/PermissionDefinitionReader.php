<?php

namespace FusionGen\Authorization;

interface PermissionDefinitionReader
{
    public function find(Permission $permission): ?PermissionDefinition;
}
