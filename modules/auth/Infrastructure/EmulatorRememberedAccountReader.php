<?php

declare(strict_types=1);

namespace Modules\Auth\Infrastructure;

use CodeIgniter\Database\BaseConnection;
use FusionGen\Authentication\AccountProfileReader;
use FusionGen\Emulators\CoreDefinition;
use FusionGen\Identity\Principal;
use Throwable;

/** Reloads the external emulator account before a persistent sign-in. */
final class EmulatorRememberedAccountReader implements RememberedAccountReader
{
    public function __construct(
        private readonly BaseConnection $accounts,
        private readonly AccountProfileReader $profiles,
        private readonly CoreDefinition $emulator,
    ) {
    }

    public function principal(int $accountId): ?Principal
    {
        if ($accountId <= 0) {
            return null;
        }

        try {
            $row = $this->accounts
                ->table($this->emulator->table('account'))
                ->select('*')
                ->where($this->emulator->column('account', 'id'), $accountId)
                ->limit(1)
                ->get()
                ->getRowArray();
        } catch (Throwable) {
            return null;
        }

        if (!is_array($row)) {
            return null;
        }

        $username = $row[$this->emulator->column('account', 'username')] ?? null;
        if (!is_string($username) || $username === '') {
            return null;
        }

        try {
            return $this->profiles->principalFor($accountId, $username);
        } catch (Throwable) {
            return null;
        }
    }
}
