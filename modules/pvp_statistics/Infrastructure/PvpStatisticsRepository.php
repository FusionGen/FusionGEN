<?php

namespace Modules\PvpStatistics\Infrastructure;

use CodeIgniter\Cache\CacheInterface;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\BaseResult;
use FusionGen\Emulators\CoreDefinition;
use FusionGen\Emulators\EmulatorRegistry;
use FusionGen\Realms\RealmCharacterDatabase;
use FusionGen\Realms\RealmDescriptor;
use RuntimeException;

/** Reads PvP statistics from the selected realm's characters database. */
final class PvpStatisticsRepository
{
    private const CACHE_VERSION = 2;
    private const CACHE_TTL = 30;

    public function __construct(
        private readonly RealmCharacterDatabase $characters,
        private readonly CacheInterface $cache,
    ) {
    }

    /**
     * @return array{
     *     supported: bool,
     *     teams2: list<array<string, mixed>>,
     *     teams3: list<array<string, mixed>>,
     *     teams5: list<array<string, mixed>>,
     *     honorableKills: list<array<string, mixed>>
     * }
     */
    public function statistics(
        RealmDescriptor $realm,
        int $teamLimit,
        int $killLimit,
    ): array {
        $teamLimit = max(1, min($teamLimit, 100));
        $killLimit = max(1, min($killLimit, 100));
        $key = 'pvp_statistics_v'
            . self::CACHE_VERSION
            . '_'
            . $realm->cacheIdentity()
            . '_'
            . $teamLimit
            . '_'
            . $killLimit;
        $cached = $this->cache->get($key);
        if ($this->validStatistics($cached)) {
            return $cached;
        }

        $definition = EmulatorRegistry::for($realm->emulator);
        $hasArena = $definition->hasQuery('pvp_arena_teams')
            && $definition->hasQuery('pvp_team_members');
        $hasHonorableKills = $definition->hasQuery('pvp_honorable_kills');
        if (!$hasArena && !$hasHonorableKills) {
            $statistics = $this->emptyStatistics(false);
            $this->cache->save($key, $statistics, self::CACHE_TTL);

            return $statistics;
        }

        $connection = $this->characters->connection($realm);

        $statistics = [
            'supported' => true,
            'teams2' => $hasArena ? $this->arenaTeams(
                $connection,
                $definition,
                2,
                $teamLimit,
            ) : [],
            'teams3' => $hasArena ? $this->arenaTeams(
                $connection,
                $definition,
                3,
                $teamLimit,
            ) : [],
            'teams5' => $hasArena ? $this->arenaTeams(
                $connection,
                $definition,
                5,
                $teamLimit,
            ) : [],
            'honorableKills' => $hasHonorableKills ? $this->honorableKills(
                $connection,
                $definition,
                $killLimit,
            ) : [],
        ];
        $this->cache->save($key, $statistics, self::CACHE_TTL);

        return $statistics;
    }

    /** @phpstan-assert array{supported: bool, teams2: list<array<string, mixed>>, teams3: list<array<string, mixed>>, teams5: list<array<string, mixed>>, honorableKills: list<array<string, mixed>>} $value */
    private function validStatistics(mixed $value): bool
    {
        return is_array($value)
            && is_bool($value['supported'] ?? null)
            && is_array($value['teams2'] ?? null)
            && is_array($value['teams3'] ?? null)
            && is_array($value['teams5'] ?? null)
            && is_array($value['honorableKills'] ?? null);
    }

    /**
     * @return array{
     *     supported: bool,
     *     teams2: list<array<string, mixed>>,
     *     teams3: list<array<string, mixed>>,
     *     teams5: list<array<string, mixed>>,
     *     honorableKills: list<array<string, mixed>>
     * }
     */
    private function emptyStatistics(bool $supported): array
    {
        return [
            'supported' => $supported,
            'teams2' => [],
            'teams3' => [],
            'teams5' => [],
            'honorableKills' => [],
        ];
    }

    /** @return list<array<string, mixed>> */
    private function arenaTeams(
        BaseConnection $connection,
        CoreDefinition $definition,
        int $type,
        int $limit,
    ): array {
        $teams = $this->queryRows(
            $connection,
            $definition,
            'pvp_arena_teams',
            [$type, $limit],
        );
        foreach ($teams as $index => $team) {
            $teams[$index]['members'] = $this->teamMembers(
                $connection,
                $definition,
                (int) $team['arenateamid'],
            );
        }

        return $teams;
    }

    /** @return list<array<string, mixed>> */
    private function teamMembers(
        BaseConnection $connection,
        CoreDefinition $definition,
        int $teamId,
    ): array {
        return $this->queryRows(
            $connection,
            $definition,
            'pvp_team_members',
            [$teamId],
        );
    }

    /** @return list<array<string, mixed>> */
    private function honorableKills(
        BaseConnection $connection,
        CoreDefinition $definition,
        int $limit,
    ): array {
        return $this->queryRows(
            $connection,
            $definition,
            'pvp_honorable_kills',
            [$limit],
        );
    }

    /**
     * @param list<int> $binds
     * @return list<array<string, mixed>>
     */
    private function queryRows(
        BaseConnection $connection,
        CoreDefinition $definition,
        string $query,
        array $binds,
    ): array {
        $result = $connection->query($definition->query($query), $binds);
        if ($result instanceof BaseResult) {
            return $result->getResultArray();
        }

        $error = $connection->error();
        $message = is_string($error['message'] ?? null) && $error['message'] !== ''
            ? $error['message']
            : 'Unknown database error.';

        throw new RuntimeException(sprintf(
            'Emulator %s rejected PvP query %s: %s',
            $definition->slug,
            $query,
            $message,
        ));
    }
}
