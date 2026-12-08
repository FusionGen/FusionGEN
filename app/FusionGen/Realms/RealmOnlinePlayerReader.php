<?php

namespace FusionGen\Realms;

use CodeIgniter\Cache\CacheInterface;
use CodeIgniter\Database\BaseResult;
use FusionGen\Emulators\EmulatorRegistry;
use RuntimeException;

/** Reads online characters through the selected emulator's exact schema. */
final class RealmOnlinePlayerReader
{
    private const CACHE_TTL = 15;
    private const MAX_PLAYERS_PER_REALM = 500;

    public function __construct(
        private readonly RealmCharacterDatabase $characters,
        private readonly CacheInterface $cache,
    ) {
    }

    /** @return list<array{guid: int, name: string, race: int, class: int, gender: int, level: int, zone: int}> */
    public function players(RealmDescriptor $realm): array
    {
        $key = 'online_players_' . $realm->cacheIdentity();
        $cached = $this->cache->get($key);
        if (is_array($cached)) {
            return array_values(array_filter($cached, 'is_array'));
        }

        $definition = EmulatorRegistry::for($realm->emulator);
        foreach (['guid', 'name', 'race', 'class', 'gender', 'level', 'zone', 'online'] as $column) {
            if (!$definition->hasColumn('characters', $column)) {
                return [];
            }
        }
        if (!$definition->hasTable('characters')) {
            return [];
        }

        $characters = $definition->table('characters');

        try {
            $result = $this->characters
                ->connection($realm)
                ->query(
                    'SELECT ' .
                        $definition->column('characters', 'guid') .
                        ' AS guid, ' .
                        $definition->column('characters', 'name') .
                        ' AS name, ' .
                        $definition->column('characters', 'race') .
                        ' AS race, ' .
                        $definition->column('characters', 'class') .
                        ' AS class, ' .
                        $definition->column('characters', 'gender') .
                        ' AS gender, ' .
                        $definition->column('characters', 'level') .
                        ' AS level, ' .
                        $definition->column('characters', 'zone') .
                        " AS zone
                     FROM {$characters}
                     WHERE " .
                        $definition->column('characters', 'online') .
                        ' = 1
                     ORDER BY ' .
                        $definition->column('characters', 'name') .
                        ' ASC LIMIT ' . self::MAX_PLAYERS_PER_REALM,
                );
            if (!$result instanceof BaseResult) {
                throw new RuntimeException(
                    'The selected emulator rejected the online-player query.',
                );
            }

            $rows = $result->getResultArray();
        } catch (\Throwable $exception) {
            throw new RuntimeException(
                'Online character data is unavailable.',
                0,
                $exception,
            );
        }

        $players = array_map(
            static fn (array $row): array => [
                'guid' => (int) ($row['guid'] ?? 0),
                'name' => (string) ($row['name'] ?? ''),
                'race' => (int) ($row['race'] ?? 0),
                'class' => (int) ($row['class'] ?? 0),
                'gender' => (int) ($row['gender'] ?? 0),
                'level' => (int) ($row['level'] ?? 0),
                'zone' => (int) ($row['zone'] ?? 0),
            ],
            $rows,
        );
        $this->cache->save($key, $players, self::CACHE_TTL);

        return $players;
    }
}
