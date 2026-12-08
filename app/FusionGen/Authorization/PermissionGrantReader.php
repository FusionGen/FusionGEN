<?php

namespace FusionGen\Authorization;

interface PermissionGrantReader
{
    /** Returns null when no explicit account or role grant exists. */
    public function grantFor(int $accountId, Permission $permission): ?bool;
}
