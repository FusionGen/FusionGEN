<?php

declare(strict_types=1);

namespace Modules\Ucp\Services;

use FusionGen\Authentication\AccountDeviceSessionRegistry;
use Modules\Auth\Infrastructure\RememberTokenStore;

final class AccountSessionManager
{
    public function __construct(
        private readonly AccountDeviceSessionRegistry $sessions,
        private readonly RememberTokenStore $rememberTokens,
    ) {
    }

    /** @return list<array<string, mixed>> */
    public function all(int $realmId, int $accountId): array
    {
        return $this->sessions->sessions($realmId, $accountId);
    }

    public function available(): bool
    {
        return $this->sessions->isAvailable();
    }

    public function revoke(
        int $realmId,
        int $accountId,
        string $sessionHash,
    ): bool {
        $selector = $this->sessions->revoke($realmId, $accountId, $sessionHash);
        if ($selector === null) {
            return false;
        }
        if ($selector !== '') {
            $this->rememberTokens->revokeSelector($selector);
        }

        return true;
    }

    public function revokeOthers(int $realmId, int $accountId): bool
    {
        $revokedSelectors = $this->sessions->revokeOthers($realmId, $accountId);
        if ($revokedSelectors === null) {
            return false;
        }
        $this->rememberTokens->revokeAccountExcept(
            $realmId,
            $accountId,
            $this->sessions->currentRememberSelector($realmId, $accountId),
        );

        return true;
    }
}
