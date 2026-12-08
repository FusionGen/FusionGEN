<?php

namespace FusionGen\Realms;

use FusionGen\Emulators\CoreDefinition;
use FusionGen\Emulators\EmulatorRegistry;
use RuntimeException;

/** Reads character, equipment, guild and optional stat data from a realm database. */
final class RealmCharacterProfileReader
{
    public function __construct(
        private readonly RealmCharacterDatabase $characters,
    ) {
    }

    /** @return array{character: array<string,mixed>, stats: array<string,mixed>, items: list<array{slot:int,itemGuid:int,itemEntry:int,enchantments:string,transmogId:int}>, guild: array{id:int,name:string}|null}|null */
    public function profile(RealmDescriptor $realm, string $identifier): ?array
    {
        $definition = EmulatorRegistry::for($realm->emulator);
        if (
            !$definition->hasTable('characters')
            || !$definition->hasColumn('characters', 'guid')
            || !$definition->hasColumn('characters', 'name')
        ) {
            throw new RuntimeException(
                'The selected emulator does not expose character profiles.',
            );
        }

        $connection = $this->characters->connection($realm);
        $characters = $definition->table('characters');
        try {
            $character = ctype_digit($identifier)
                ? $connection
                    ->query(
                        'SELECT * FROM ' .
                            $characters .
                            ' WHERE ' .
                            $definition->column('characters', 'guid') .
                            ' = ? LIMIT 1',
                        [(int) $identifier],
                    )
                    ->getRowArray()
                : $connection
                    ->query(
                        'SELECT * FROM ' .
                            $characters .
                            ' WHERE ' .
                            $definition->column('characters', 'name') .
                            ' = ? LIMIT 1',
                        [$identifier],
                    )
                    ->getRowArray();
        } catch (\Throwable $exception) {
            throw new RuntimeException(
                'Character data is unavailable.',
                0,
                $exception,
            );
        }
        if (!is_array($character)) {
            return null;
        }

        $character = $this->normalizeCharacter($character, $definition);

        $guid = (int) ($character['guid'] ?? 0);
        if ($guid <= 0) {
            return null;
        }

        return [
            'character' => $character,
            'stats' => $this->stats($connection, $definition, $guid),
            'items' => $this->items($connection, $definition, $guid),
            'guild' => $this->guild($connection, $definition, $guid),
        ];
    }

    /** @return array<string,mixed> */
    private function stats(
        \CodeIgniter\Database\BaseConnection $connection,
        CoreDefinition $definition,
        int $guid,
    ): array {
        $fields = [
            'maxhealth',
            'maxpower1',
            'strength',
            'agility',
            'stamina',
            'intellect',
            'spirit',
            'armor',
            'blockPct',
            'dodgePct',
            'parryPct',
            'critPct',
            'rangedCritPct',
            'spellCritPct',
            'attackPower',
            'spellPower',
            'resilience',
            'mastery',
            'versatility',
        ];
        $stats = [];
        foreach ($fields as $field) {
            if ($definition->hasColumn('character_stats', $field)) {
                $stats[$field] = null;
            }
        }
        if (!$definition->hasTable('character_stats')) {
            return $stats;
        }

        try {
            $row = $connection
                ->query(
                    'SELECT * FROM ' .
                        $definition->table('character_stats') .
                        ' WHERE ' .
                        $definition->column('character_stats', 'guid') .
                        ' = ? LIMIT 1',
                    [$guid],
                )
                ->getRowArray();

            if (!is_array($row)) {
                return $stats;
            }

            foreach (array_keys($stats) as $field) {
                if (!$definition->hasColumn('character_stats', $field)) {
                    continue;
                }

                $source = $definition->column('character_stats', $field);
                $stats[$field] = $row[$source] ?? null;
            }

            return $stats;
        } catch (\Throwable) {
            return $stats;
        }
    }

    /** @return list<array{slot:int,itemGuid:int,itemEntry:int,enchantments:string,transmogId:int}> */
    private function items(
        \CodeIgniter\Database\BaseConnection $connection,
        CoreDefinition $definition,
        int $guid,
    ): array {
        if (!$definition->hasQuery('get_inventory_item')) {
            return [];
        }

        try {
            $rows = $connection
                ->query($definition->query('get_inventory_item'), [$guid])
                ->getResultArray();
        } catch (\Throwable $exception) {
            throw new RuntimeException(
                'Character equipment data is unavailable.',
                0,
                $exception,
            );
        }

        $items = array_map(
            static fn (array $row): array => [
                'slot' => (int) ($row['slot'] ?? -1),
                'itemGuid' => (int) ($row['item'] ?? 0),
                'itemEntry' => (int) ($row['itemEntry'] ?? 0),
                'enchantments' => is_string($row['enchantments'] ?? null)
                    ? $row['enchantments']
                    : '',
                'transmogId' => 0,
            ],
            $rows,
        );

        return $this->applyTransmogs($connection, $definition, $items);
    }

    /**
     * @param list<array{slot:int,itemGuid:int,itemEntry:int,enchantments:string,transmogId:int}> $items
     * @return list<array{slot:int,itemGuid:int,itemEntry:int,enchantments:string,transmogId:int}>
     */
    private function applyTransmogs(
        \CodeIgniter\Database\BaseConnection $connection,
        CoreDefinition $definition,
        array $items,
    ): array {
        if (
            !$definition->hasTable('item_instance_transmog')
            || !$definition->hasColumn('item_instance_transmog', 'itemGuid')
            || !$definition->hasColumn('item_instance_transmog', 'transmogrifyId')
        ) {
            return $items;
        }

        $itemGuids = array_values(array_unique(array_filter(
            array_column($items, 'itemGuid'),
            static fn (int $itemGuid): bool => $itemGuid > 0,
        )));
        if ($itemGuids === []) {
            return $items;
        }

        $guidColumn = $definition->column('item_instance_transmog', 'itemGuid');
        $transmogColumn = $definition->column('item_instance_transmog', 'transmogrifyId');
        try {
            $rows = $connection
                ->table($definition->table('item_instance_transmog'))
                ->select('*')
                ->whereIn($guidColumn, $itemGuids)
                ->get()
                ->getResultArray();
        } catch (\Throwable $exception) {
            log_message('warning', 'Character transmogrification data is unavailable: {type}', [
                'type' => $exception::class,
            ]);

            return $items;
        }

        $transmogs = [];
        foreach ($rows as $row) {
            $itemGuid = is_numeric($row[$guidColumn] ?? null)
                ? (int) $row[$guidColumn]
                : 0;
            $transmogId = is_numeric($row[$transmogColumn] ?? null)
                ? (int) $row[$transmogColumn]
                : 0;
            if ($itemGuid > 0 && $transmogId > 0) {
                $transmogs[$itemGuid] = $transmogId;
            }
        }

        foreach ($items as &$item) {
            $item['transmogId'] = $transmogs[$item['itemGuid']] ?? 0;
        }
        unset($item);

        return $items;
    }

    /** @return array{id:int,name:string}|null */
    private function guild(
        \CodeIgniter\Database\BaseConnection $connection,
        CoreDefinition $definition,
        int $guid,
    ): ?array {
        try {
            $guild = $definition->table('guild');
            $members = $definition->table('guild_member');
            $row = $connection
                ->query(
                    'SELECT g.' .
                        $definition->column('guild', 'guildid') .
                        ' AS id, g.' .
                        $definition->column('guild', 'name') .
                        ' AS name' .
                        ' FROM ' .
                        $guild .
                        ' AS g LEFT JOIN ' .
                        $members .
                        ' AS gm ON gm.' .
                        $definition->column('guild_member', 'guildid') .
                        ' = g.' .
                        $definition->column('guild', 'guildid') .
                        ' WHERE gm.' .
                        $definition->column('guild_member', 'guid') .
                        ' = ? OR g.' .
                        $definition->column('guild', 'leaderguid') .
                        ' = ? LIMIT 1',
                    [$guid, $guid],
                )
                ->getRowArray();
        } catch (\Throwable) {
            return null;
        }

        return is_array($row) && (int) ($row['id'] ?? 0) > 0
            ? [
                'id' => (int) $row['id'],
                'name' => (string) ($row['name'] ?? ''),
            ]
            : null;
    }

    /** @param array<string, mixed> $character @return array<string, mixed> */
    private function normalizeCharacter(
        array $character,
        CoreDefinition $definition,
    ): array {
        $fields = [
            'guid',
            'name',
            'race',
            'class',
            'gender',
            'level',
            'zone',
            'totalKills',
            'totalHonorPoints',
            'arenaPoints',
        ];
        foreach ($fields as $field) {
            if (!$definition->hasColumn('characters', $field)) {
                continue;
            }
            $source = $definition->column('characters', $field);
            $character[$field] = $character[$source] ?? null;
        }

        // Soft-deleted characters keep their display name in a core-owned field.
        if (
            (!is_string($character['name'] ?? null) || trim($character['name']) === '')
            && $definition->hasColumn('characters', 'deletedName')
        ) {
            $deletedName = $character[$definition->column('characters', 'deletedName')] ?? null;
            if (is_string($deletedName) && trim($deletedName) !== '') {
                $character['name'] = $deletedName;
            }
        }

        return $character;
    }
}
