<?php

namespace Modules\Store\Infrastructure;

use CodeIgniter\Database\BaseResult;
use FusionGen\Emulators\EmulatorRegistry;
use FusionGen\Realms\RealmCharacterDatabase;
use FusionGen\Realms\RealmDescriptor;
use FusionGen\Wow\WowCatalog;
use RuntimeException;

/** Performs ownership and online-state checks with the selected core's exact schema. */
final class StoreCharacterReader
{
    private const MAX_CHARACTERS_PER_REALM = 100;

    /** @var array<string, list<array{guid: int, name: string, online: bool, zone: string}>> */
    private array $accountCharacters = [];

    public function __construct(
        private readonly RealmCharacterDatabase $databases,
        private readonly WowCatalog $catalog,
    ) {
    }

    /** @return list<array{guid: int, name: string, online: bool, zone: string}> */
    public function forAccount(RealmDescriptor $realm, int $accountId): array
    {
        $cacheKey = $realm->cacheIdentity() . ':' . $accountId;
        if (isset($this->accountCharacters[$cacheKey])) {
            return $this->accountCharacters[$cacheKey];
        }
        $definition = EmulatorRegistry::for($realm->emulator);
        if (!$definition->hasTable('characters')) {
            throw new RuntimeException(
                'The selected emulator does not expose store character data.',
            );
        }
        foreach (['guid', 'account', 'name', 'online'] as $column) {
            if (!$definition->hasColumn('characters', $column)) {
                throw new RuntimeException(
                    'The selected emulator does not expose store character data.',
                );
            }
        }

        $table = $definition->table('characters');
        $guid = $definition->column('characters', 'guid');
        $account = $definition->column('characters', 'account');
        $name = $definition->column('characters', 'name');
        $online = $definition->column('characters', 'online');
        $zone = $definition->hasColumn('characters', 'zone')
            ? ', ' . $definition->column('characters', 'zone') . ' AS zone'
            : '';
        $result = $this->databases->connection($realm)->query(
            'SELECT ' . $guid . ' AS guid, ' . $name . ' AS name, ' . $online . ' AS online' . $zone
                . ' FROM ' . $table . ' WHERE ' . $account . ' = ? ORDER BY ' . $name . ' ASC LIMIT '
                . self::MAX_CHARACTERS_PER_REALM,
            [$accountId],
        );
        if (!$result instanceof BaseResult) {
            throw new RuntimeException(
                'The selected emulator rejected the store character query.',
            );
        }

        $rows = $result->getResultArray();

        $characters = array_map(
            fn (array $row): array => [
                'guid' => (int) ($row['guid'] ?? 0),
                'name' => trim((string) ($row['name'] ?? '')),
                'online' => (int) ($row['online'] ?? 0) === 1,
                'zone' => $this->catalog->zone((int) ($row['zone'] ?? 0)),
            ],
            $rows,
        );

        return $this->accountCharacters[$cacheKey] = array_values(array_filter(
            $characters,
            static fn (array $character): bool => $character['guid'] > 0
                && $character['name'] !== '',
        ));
    }

    /** @return array{guid: int, name: string, online: bool, zone: string}|null */
    public function owned(RealmDescriptor $realm, int $accountId, int $guid): ?array
    {
        foreach ($this->forAccount($realm, $accountId) as $character) {
            if ($character['guid'] === $guid) {
                return $character;
            }
        }

        return null;
    }
}
