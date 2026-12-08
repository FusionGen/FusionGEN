<?php

namespace Modules\Armory\Infrastructure;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\BaseResult;
use FusionGen\Emulators\CoreDefinition;
use FusionGen\Emulators\EmulatorRegistry;
use FusionGen\Realms\RealmCharacterDatabase;
use FusionGen\Realms\RealmDescriptor;
use FusionGen\Realms\RealmWorldDatabase;
use InvalidArgumentException;
use RuntimeException;

/**
 * Reads a bounded page of search results from the selected realm only.
 *
 * All values, including LIMIT and OFFSET, are sent as bound query parameters.
 */
final class ArmorySearchReader
{
    public function __construct(
        private readonly RealmCharacterDatabase $characters,
        private readonly RealmWorldDatabase $world,
    ) {
    }

    /** @return list<array<string, mixed>> */
    public function find(
        RealmDescriptor $realm,
        string $type,
        string $search,
        int $limit,
        int $offset,
    ): array {
        $limit = max(1, min($limit, 100));
        $offset = max(0, min($offset, 10_000));
        $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search) . '%';
        $definition = EmulatorRegistry::for($realm->emulator);

        return match ($type) {
            'items' => $this->items($realm, $definition, $like, $limit, $offset),
            'guilds' => $this->guilds($realm, $definition, $like, $limit, $offset),
            'characters' => $this->characters($realm, $definition, $like, $limit, $offset),
            default => throw new InvalidArgumentException(
                'Unknown Armory search type.',
            ),
        };
    }

    /** @return list<array<string, mixed>> */
    private function items(
        RealmDescriptor $realm,
        CoreDefinition $definition,
        string $like,
        int $limit,
        int $offset,
    ): array {
        $requiredColumns = ['entry', 'name', 'ItemLevel', 'RequiredLevel', 'Quality'];
        if (
            $realm->expansion > 4
            || !$definition->hasTable('item_template')
            || !$this->hasColumns($definition, 'item_template', $requiredColumns)
        ) {
            return [];
        }

        $table = $definition->table('item_template');
        $name = $definition->column('item_template', 'name');
        $level = $definition->column('item_template', 'ItemLevel');

        return $this->queryRows(
            $this->world->connection($realm),
            'SELECT '
                . $definition->column('item_template', 'entry') . ' AS id, '
                . $name . ' AS name, '
                . $level . ' AS level, '
                . $definition->column('item_template', 'RequiredLevel') . ' AS required, '
                . $definition->column('item_template', 'Quality') . ' AS quality'
                . ' FROM ' . $table
                . ' WHERE ' . $name . ' LIKE ? ESCAPE \'!\''
                . ' ORDER BY ' . $level . ' DESC LIMIT ? OFFSET ?',
            [$like, $limit, $offset],
        );
    }

    /** @return list<array<string, mixed>> */
    private function guilds(
        RealmDescriptor $realm,
        CoreDefinition $definition,
        string $like,
        int $limit,
        int $offset,
    ): array {
        if (
            !$definition->hasTable('guild')
            || !$definition->hasTable('guild_member')
            || !$definition->hasTable('characters')
            || !$this->hasColumns($definition, 'guild', ['guildid', 'name', 'leaderguid'])
            || !$this->hasColumns($definition, 'guild_member', ['guildid', 'guid'])
            || !$this->hasColumns($definition, 'characters', ['guid', 'name'])
        ) {
            return [];
        }

        $guildId = $definition->column('guild', 'guildid');
        $guildName = $definition->column('guild', 'name');
        $memberGuildId = $definition->column('guild_member', 'guildid');
        $memberGuid = $definition->column('guild_member', 'guid');
        $characterGuid = $definition->column('characters', 'guid');
        $characterName = $definition->column('characters', 'name');

        return $this->queryRows(
            $this->characters->connection($realm),
            'SELECT g.' . $guildId . ' AS id, '
                . 'g.' . $guildName . ' AS name, '
                . 'COUNT(gm.' . $memberGuid . ') AS members, '
                . 'c.' . $characterName . ' AS leader'
                . ' FROM ' . $definition->table('guild') . ' AS g'
                . ' INNER JOIN ' . $definition->table('guild_member') . ' AS gm'
                . ' ON gm.' . $memberGuildId . ' = g.' . $guildId
                . ' INNER JOIN ' . $definition->table('characters') . ' AS c'
                . ' ON c.' . $characterGuid . ' = g.'
                . $definition->column('guild', 'leaderguid')
                . ' WHERE g.' . $guildName . ' LIKE ? ESCAPE \'!\''
                . ' GROUP BY g.' . $guildId . ', g.' . $guildName . ', c.' . $characterName
                . ' ORDER BY g.' . $guildName . ' ASC LIMIT ? OFFSET ?',
            [$like, $limit, $offset],
        );
    }

    /** @return list<array<string, mixed>> */
    private function characters(
        RealmDescriptor $realm,
        CoreDefinition $definition,
        string $like,
        int $limit,
        int $offset,
    ): array {
        $requiredColumns = ['guid', 'name', 'race', 'class', 'level'];
        if (
            !$definition->hasTable('characters')
            || !$this->hasColumns($definition, 'characters', $requiredColumns)
        ) {
            return [];
        }

        $table = $definition->table('characters');
        $name = $definition->column('characters', 'name');
        $level = $definition->column('characters', 'level');
        $zone = $definition->hasColumn('characters', 'zone')
            ? ', ' . $definition->column('characters', 'zone') . ' AS zone'
            : '';

        return $this->queryRows(
            $this->characters->connection($realm),
            'SELECT '
                . $definition->column('characters', 'guid') . ' AS id, '
                . $name . ' AS name, '
                . $definition->column('characters', 'race') . ' AS race, '
                . $definition->column('characters', 'class') . ' AS class, '
                . $level . ' AS level'
                . $zone
                . ' FROM ' . $table
                . ' WHERE ' . $name . ' LIKE ? ESCAPE \'!\''
                . ' ORDER BY ' . $level . ' DESC LIMIT ? OFFSET ?',
            [$like, $limit, $offset],
        );
    }

    /** @param list<string> $columns */
    private function hasColumns(
        CoreDefinition $definition,
        string $table,
        array $columns,
    ): bool {
        foreach ($columns as $column) {
            if (!$definition->hasColumn($table, $column)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param list<int|string> $binds
     * @return list<array<string, mixed>>
     */
    private function queryRows(
        BaseConnection $connection,
        string $query,
        array $binds,
    ): array {
        $result = $connection->query($query, $binds);
        if ($result instanceof BaseResult) {
            return $result->getResultArray();
        }

        throw new RuntimeException('The selected emulator rejected the Armory query.');
    }
}
