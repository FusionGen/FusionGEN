<?php

namespace FusionGen\Authentication;

use Closure;
use RuntimeException;

/** Binds account sessions to the selected authentication realm and generation. */
final class AccountSessionGuard
{
    private ?int $realmId = null;

    /** @var Closure(): int */
    private readonly Closure $realmIdResolver;

    /** @param Closure(): int $realmIdResolver */
    public function __construct(
        private readonly AccountSessionVersionStore $versions,
        Closure $realmIdResolver,
    ) {
        $this->realmIdResolver = $realmIdResolver;
    }

    public function realmId(): int
    {
        if ($this->realmId !== null) {
            return $this->realmId;
        }

        $realmId = ($this->realmIdResolver)();
        if ($realmId <= 0) {
            throw new RuntimeException('The authentication realm ID is invalid.');
        }

        return $this->realmId = $realmId;
    }

    public function version(int $accountId): int
    {
        return $this->versions->version($this->realmId(), $accountId);
    }

    public function valid(
        int $realmId,
        int $accountId,
        int $securityVersion,
    ): bool {
        return $realmId === $this->realmId()
            && $securityVersion >= 0
            && $securityVersion === $this->version($accountId);
    }

    public function invalidate(int $accountId): bool
    {
        return $accountId > 0
            && $this->versions->invalidate($this->realmId(), $accountId);
    }
}
