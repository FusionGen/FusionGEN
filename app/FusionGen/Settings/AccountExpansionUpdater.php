<?php

namespace FusionGen\Settings;

use CodeIgniter\Database\BaseConnection;
use Config\Authentication;
use FusionGen\Emulators\EmulatorRegistry;
use FusionGen\Realms\RealmRegistry;
use RuntimeException;

/** Updates account expansion using only the active realm's own schema mapping. */
final class AccountExpansionUpdater
{
    public function __construct(
        private readonly BaseConnection $accountDatabase,
        private readonly RealmRegistry $realms,
    ) {
    }

    public function update(int $expansion): void
    {
        $realm = $this->realms->authenticationRealm(config(Authentication::class)->realmId);
        if ($realm === null) {
            throw new RuntimeException('An authentication realm is required to update account expansion.');
        }

        $definition = EmulatorRegistry::for($realm->emulator);
        $this->accountDatabase->table($definition->table('account'))
            ->set($definition->column('account', 'expansion'), $expansion)
            ->update();
    }
}
