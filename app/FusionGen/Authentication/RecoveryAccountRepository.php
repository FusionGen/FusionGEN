<?php

namespace FusionGen\Authentication;

use CodeIgniter\Database\BaseConnection;
use Config\Authentication;
use FusionGen\Emulators\EmulatorRegistry;
use FusionGen\Realms\RealmRegistry;
use Throwable;

/** Reads recovery accounts through the concrete authentication realm's emulator map. */
final class RecoveryAccountRepository
{
    public function __construct(
        private readonly BaseConnection $accounts,
        private readonly RealmRegistry $realms,
        private readonly Authentication $authentication,
    ) {
    }

    public function findByEmail(string $email): ?RecoveryAccount
    {
        return $this->find('email', $email);
    }

    public function findByUsername(string $username): ?RecoveryAccount
    {
        return $this->find('username', $username);
    }

    private function find(string $field, string $value): ?RecoveryAccount
    {
        if ($value === '') {
            return null;
        }

        try {
            $realm = $this->realms->authenticationRealm($this->authentication->realmId);
            if ($realm === null) {
                return null;
            }

            $emulator = EmulatorRegistry::for($realm->emulator);
            $emailColumn = $emulator->column('account', 'email');
            $usernameColumn = $emulator->column('account', 'username');
            $row = $this->accounts
                ->table($emulator->table('account'))
                ->select([
                    $emulator->column('account', 'id') . ' AS id',
                    $usernameColumn . ' AS username',
                    $emailColumn . ' AS email',
                ])
                ->where($field === 'email' ? $emailColumn : $usernameColumn, $value)
                ->limit(1)
                ->get()
                ->getRowArray();
        } catch (Throwable) {
            return null;
        }

        if (
            !is_array($row) ||
            (int) ($row['id'] ?? 0) <= 0 ||
            !is_string($row['username'] ?? null) ||
            !is_string($row['email'] ?? null) ||
            $row['username'] === '' ||
            !filter_var($row['email'], FILTER_VALIDATE_EMAIL)
        ) {
            return null;
        }

        return new RecoveryAccount((int) $row['id'], $row['username'], $row['email']);
    }
}
