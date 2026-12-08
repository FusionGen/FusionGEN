<?php

declare(strict_types=1);

namespace Modules\Auth\Infrastructure;

interface RememberTokenStore
{
    public function find(string $selectorHash): ?RememberToken;

    public function store(RememberToken $token, int $maximumTokens): bool;

    public function rotate(
        string $oldSelectorHash,
        RememberToken $token,
        int $maximumTokens,
    ): bool;

    public function revokeSelector(string $selectorHash): void;

    public function revokeAccount(int $realmId, int $accountId): void;

    public function revokeAccountExcept(
        int $realmId,
        int $accountId,
        ?string $selectorHash,
    ): void;

    public function purgeExpired(int $now): void;
}
