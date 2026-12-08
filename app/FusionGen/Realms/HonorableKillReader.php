<?php

namespace FusionGen\Realms;

use CodeIgniter\Cache\CacheInterface;
use CodeIgniter\Database\BaseResult;
use FusionGen\Emulators\EmulatorRegistry;
use RuntimeException;

/** Reads the portable honorable-kill leaderboard from a realm characters database. */
final class HonorableKillReader
{
    private const CACHE_TTL = 30;

    public function __construct(
        private readonly RealmCharacterDatabase $characters,
        private readonly CacheInterface $cache,
    ) {
    }

    /** @return list<array<string, mixed>> */
    public function topPlayers(RealmDescriptor $realm, int $limit): array
    {
        $definition = EmulatorRegistry::for($realm->emulator);
        if (!$definition->hasQuery('pvp_honorable_kills')) {
            return [];
        }

        $limit = max(1, min($limit, 100));
        $key = 'pvp_honorable_kills_' . $realm->cacheIdentity() . '_' . $limit;
        $cached = $this->cache->get($key);
        if (is_array($cached)) {
            return $this->normalizePlayers($cached, $limit);
        }

        $connection = $this->characters->connection($realm);
        $result = $connection->query(
            $definition->query('pvp_honorable_kills'),
            [$limit],
        );
        if ($result instanceof BaseResult) {
            $players = $this->normalizePlayers(
                $result->getResultArray(),
                $limit,
            );
            $this->cache->save($key, $players, self::CACHE_TTL);

            return $players;
        }

        $error = $connection->error();
        $message = is_string($error['message'] ?? null) && $error['message'] !== ''
            ? $error['message']
            : 'Unknown database error.';

        throw new RuntimeException(sprintf(
            'Emulator %s rejected its honorable-kill query: %s',
            $definition->slug,
            $message,
        ));
    }

    /**
     * @param array<array-key, mixed> $rows
     * @return list<array{guid: int, name: string, level: int, race: int, class: int, gender: int, kills: int}>
     */
    private function normalizePlayers(array $rows, int $limit): array
    {
        $players = [];
        foreach (array_slice($rows, 0, $limit) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $guid = $this->integer($row['guid'] ?? null, 1, 4_294_967_295);
            $level = $this->integer($row['level'] ?? null, 1, 255);
            $race = $this->integer($row['race'] ?? null, 1, 255);
            $class = $this->integer($row['class'] ?? null, 1, 255);
            $gender = $this->integer($row['gender'] ?? null, 0, 2);
            $kills = $this->integer($row['kills'] ?? null, 1, 4_294_967_295);
            $name = is_string($row['name'] ?? null)
                ? trim($row['name'])
                : '';
            $name = preg_replace('/[\x00-\x1F\x7F]/u', '', $name) ?? '';
            $name = mb_substr($name, 0, 64, 'UTF-8');
            if (
                $guid === null
                || $level === null
                || $race === null
                || $class === null
                || $gender === null
                || $kills === null
                || $name === ''
            ) {
                continue;
            }
            $players[] = compact(
                'guid',
                'name',
                'level',
                'race',
                'class',
                'gender',
                'kills',
            );
        }

        return $players;
    }

    private function integer(
        mixed $value,
        int $minimum,
        int $maximum,
    ): ?int {
        if (!is_int($value) && !(is_string($value) && ctype_digit($value))) {
            return null;
        }
        $value = (int) $value;

        return $value >= $minimum && $value <= $maximum ? $value : null;
    }
}
