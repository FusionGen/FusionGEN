<?php

namespace FusionGen\Installation;

use CodeIgniter\Database\BaseConnection;
use FusionGen\Emulators\EmulatorRegistry;
use FusionGen\Realms\RealmRegistry;

/** Locates an existing game account and creates its CMS profile if missing. */
final class OwnerBootstrapper
{
    public function __construct(
        private readonly BaseConnection $cmsDatabase,
        private readonly BaseConnection $accountDatabase,
        private readonly RealmRegistry $realms,
    ) {
    }

    public function findAccountId(string $username): ?int
    {
        $realm = $this->realms->authenticationRealm();
        if ($realm === null) {
            return null;
        }
        $definition = EmulatorRegistry::for($realm->emulator);
        $account = $this->accountDatabase
            ->table($definition->table('account'))
            ->select($definition->column('account', 'id') . ' AS id')
            ->where($definition->column('account', 'username'), $username)
            ->limit(1)
            ->get()
            ->getRowArray();

        return is_array($account) && (int) ($account['id'] ?? 0) > 0
            ? (int) $account['id']
            : null;
    }

    public function ensureCmsProfile(int $accountId, string $username): void
    {
        $existing = $this->cmsDatabase
            ->table('account_data')
            ->select('id')
            ->where('id', $accountId)
            ->limit(1)
            ->get()
            ->getRowArray();
        if ($existing !== null) {
            return;
        }

        $this->cmsDatabase->table('account_data')->insert([
            'id' => $accountId,
            'nickname' => $username,
            'language' => 'english',
            'avatar' => '1',
        ]);
    }
}
