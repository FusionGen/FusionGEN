<?php

declare(strict_types=1);

namespace FusionGen\Administration;

use FusionGen\Authentication\AccountSessionGuard;
use FusionGen\Identity\Principal;

final class AdminPinService
{
    public function __construct(
        private readonly AdminPinRepository $pins,
        private readonly AdminPinHasher $hasher,
        private readonly AdminAccessSession $access,
        private readonly AccountSessionGuard $sessions,
    ) {
    }

    public function realmId(): int
    {
        return $this->sessions->realmId();
    }

    public function pin(Principal $principal): ?AdminPinRecord
    {
        return $this->pins->find($this->realmId(), $principal->accountId);
    }

    public function isConfigured(Principal $principal): bool
    {
        return $this->pin($principal)?->isConfigured() === true;
    }

    public function isUnlocked(Principal $principal): bool
    {
        $pin = $this->pin($principal);

        return $pin !== null
            && $pin->isConfigured()
            && $this->access->isGranted($principal, $this->realmId(), $pin);
    }

    public function verifyAndUnlock(Principal $principal, string $pin): bool
    {
        $record = $this->pin($principal);
        if (
            $record === null
            || !$record->isConfigured()
            || !$this->hasher->verify($pin, (string) $record->hash)
        ) {
            return false;
        }

        if ($this->hasher->needsRehash((string) $record->hash)) {
            $record = $this->pins->save(
                $this->realmId(),
                $principal->accountId,
                $this->hasher->hash($pin),
            );
        }
        $this->access->grant($principal, $this->realmId(), $record->version);

        return true;
    }

    public function configureAndUnlock(Principal $principal, string $pin): void
    {
        $record = $this->pins->save(
            $this->realmId(),
            $principal->accountId,
            $this->hasher->hash($pin),
        );
        $this->access->grant($principal, $this->realmId(), $record->version);
    }

    public function configureFor(int $accountId, string $pin): void
    {
        $this->pins->save(
            $this->realmId(),
            $accountId,
            $this->hasher->hash($pin),
        );
    }

    public function resetFor(int $accountId): bool
    {
        $this->pins->reset($this->realmId(), $accountId);

        return $this->sessions->invalidate($accountId);
    }

    /** @param list<int> $accountIds
     *  @return list<int>
     */
    public function configuredAccountIds(array $accountIds): array
    {
        return $this->pins->configuredAccountIds($this->realmId(), $accountIds);
    }

    public function change(Principal $principal, string $pin): bool
    {
        $this->pins->save(
            $this->realmId(),
            $principal->accountId,
            $this->hasher->hash($pin),
        );
        $this->access->clearGrant();

        return $this->sessions->invalidate($principal->accountId);
    }
}
