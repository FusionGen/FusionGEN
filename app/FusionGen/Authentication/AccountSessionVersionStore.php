<?php

namespace FusionGen\Authentication;

interface AccountSessionVersionStore
{
    public function version(int $realmId, int $accountId): int;

    public function invalidate(int $realmId, int $accountId): bool;
}
