<?php

declare(strict_types=1);

namespace Modules\SideboxTop\Infrastructure;

use CodeIgniter\Cache\CacheInterface;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\BaseResult;
use FusionGen\Emulators\CoreDefinition;
use FusionGen\Emulators\EmulatorRegistry;
use FusionGen\Realms\RealmCharacterDatabase;
use FusionGen\Realms\RealmDescriptor;
use FusionGen\Wow\CharacterFaction;
use RuntimeException;
use Throwable;

/** Reads structured rankings using only mappings owned by each emulator definition. */
final class TopRankingReader
{
    private const PLAYER_FIELDS = ['guid', 'name', 'level', 'class', 'race', 'gender'];

    public function __construct(
        private readonly RealmCharacterDatabase $characters,
        private readonly CacheInterface $cache,
        private readonly int $cacheSeconds,
    ) {
    }

    /**
     * @return array{
     *     pvp: array<string, list<array<string, int|string>>>,
     *     achievements: list<array<string, int|string>>,
     *     guilds: list<array<string, int|string>>,
     *     capabilities: array{today: bool, yesterday: bool, achievements: bool, guilds: bool}
     * }
     */
    public function rankings(RealmDescriptor $realm, int $limit): array
    {
        $limit = max(1, min(50, $limit));
        $key = 'sidebox_top_' . $realm->cacheIdentity() . '_' . $limit;
        if ($this->cacheSeconds > 0) {
            $cached = $this->cache->get($key);
            if (is_array($cached)) {
                return $cached;
            }
        }

        $definition = EmulatorRegistry::for($realm->emulator);
        $connection = $this->characters->connection($realm);
        $daily = $this->hasDistinctDailyKills($definition);
        $achievements = $this->supportsAchievements($definition);
        $achievementPlayers = [];
        $guilds = [];
        if ($achievements) {
            try {
                $achievementPlayers = $this->achievementPlayers($connection, $definition, $limit);
                $guilds = $this->guilds($connection, $definition, $limit);
            } catch (Throwable $exception) {
                $achievements = false;
                log_message(
                    'warning',
                    'Achievement rankings for realm {realm} are unavailable: {message}',
                    ['realm' => $realm->id, 'message' => $exception->getMessage()],
                );
            }
        }
        $rankings = [
            'pvp' => [
                'total' => $this->players($connection, $definition, 'totalKills', $limit),
                'today' => $daily
                    ? $this->players($connection, $definition, 'todayKills', $limit)
                    : [],
                'yesterday' => $daily
                    ? $this->players($connection, $definition, 'yesterdayKills', $limit)
                    : [],
            ],
            'achievements' => $achievementPlayers,
            'guilds' => $guilds,
            'capabilities' => [
                'today' => $daily,
                'yesterday' => $daily,
                'achievements' => $achievements,
                'guilds' => $achievements,
            ],
        ];

        if ($this->cacheSeconds > 0) {
            $this->cache->save($key, $rankings, $this->cacheSeconds);
        }

        return $rankings;
    }

    /** @return list<array<string, int|string>> */
    private function players(
        BaseConnection $connection,
        CoreDefinition $definition,
        string $scoreField,
        int $limit,
    ): array {
        foreach ([...self::PLAYER_FIELDS, $scoreField] as $field) {
            if (!$definition->hasColumn('characters', $field)) {
                return [];
            }
        }

        $characters = $definition->table('characters');
        $characterGuid = $definition->column('characters', 'guid');
        $score = $definition->column('characters', $scoreField);
        $select = $this->playerSelect($definition);
        $select[] = 'c.' . $score . ' AS score';
        $guildJoin = $this->guildJoin($definition);
        if ($guildJoin !== null) {
            $select[] = 'COALESCE(g.' . $guildJoin['guildName'] . ', \'\') AS guild';
        } else {
            $select[] = '\'\' AS guild';
        }

        $builder = $connection->table($characters . ' c')
            ->select(implode(', ', $select), false);
        if ($guildJoin !== null) {
            $builder
                ->join(
                    $guildJoin['memberTable'] . ' gm',
                    'gm.' . $guildJoin['memberGuid'] . ' = c.' . $characterGuid,
                    'left',
                    false,
                )
                ->join(
                    $guildJoin['guildTable'] . ' g',
                    'g.' . $guildJoin['guildId'] . ' = gm.' . $guildJoin['memberGuildId'],
                    'left',
                    false,
                );
        }
        $result = $builder
            ->where('c.' . $score . ' >', 0)
            ->where('c.' . $definition->column('characters', 'name') . ' !=', '')
            ->orderBy('c.' . $score, 'DESC')
            ->limit($limit)
            ->get();

        return $this->normalizePlayers($result, $limit);
    }

    /** @return list<array<string, int|string>> */
    private function achievementPlayers(
        BaseConnection $connection,
        CoreDefinition $definition,
        int $limit,
    ): array {
        $characters = $definition->table('characters');
        $achievements = $definition->table('character_achievement');
        $characterGuid = $definition->column('characters', 'guid');
        $achievementGuid = $definition->column('character_achievement', 'guid');
        $achievement = $definition->column('character_achievement', 'achievement');
        $select = $this->playerSelect($definition);
        $select[] = 'COUNT(ca.' . $achievement . ') AS score';
        $guildJoin = $this->guildJoin($definition);
        if ($guildJoin !== null) {
            $select[] = 'COALESCE(g.' . $guildJoin['guildName'] . ', \'\') AS guild';
        } else {
            $select[] = '\'\' AS guild';
        }

        $builder = $connection->table($characters . ' c')
            ->select(implode(', ', $select), false)
            ->join(
                $achievements . ' ca',
                'ca.' . $achievementGuid . ' = c.' . $characterGuid,
                'inner',
                false,
            );
        if ($guildJoin !== null) {
            $builder
                ->join(
                    $guildJoin['memberTable'] . ' gm',
                    'gm.' . $guildJoin['memberGuid'] . ' = c.' . $characterGuid,
                    'left',
                    false,
                )
                ->join(
                    $guildJoin['guildTable'] . ' g',
                    'g.' . $guildJoin['guildId'] . ' = gm.' . $guildJoin['memberGuildId'],
                    'left',
                    false,
                );
        }

        $group = array_map(
            static fn (string $field): string => 'c.' . $definition->column('characters', $field),
            self::PLAYER_FIELDS,
        );
        if ($guildJoin !== null) {
            $group[] = 'g.' . $guildJoin['guildName'];
        }
        $result = $builder
            ->groupBy(implode(', ', $group), false)
            ->orderBy('score', 'DESC', false)
            ->limit($limit)
            ->get();

        return $this->normalizePlayers($result, $limit);
    }

    /** @return list<array<string, int|string>> */
    private function guilds(
        BaseConnection $connection,
        CoreDefinition $definition,
        int $limit,
    ): array {
        $join = $this->guildJoin($definition);
        if ($join === null) {
            return [];
        }

        $characters = $definition->table('characters');
        $achievements = $definition->table('character_achievement');
        $characterGuid = $definition->column('characters', 'guid');
        $characterName = $definition->column('characters', 'name');
        $characterRace = $definition->column('characters', 'race');
        $achievementGuid = $definition->column('character_achievement', 'guid');
        $achievement = $definition->column('character_achievement', 'achievement');
        $leaderGuid = $definition->column('guild', 'leaderguid');
        $select = [
            'g.' . $join['guildId'] . ' AS guildId',
            'g.' . $join['guildName'] . ' AS name',
            'g.' . $leaderGuid . ' AS leaderGuid',
            'leader.' . $characterName . ' AS leaderName',
            'leader.' . $characterRace . ' AS leaderRace',
            'ROUND(COUNT(ca.' . $achievement . ') / NULLIF(COUNT(DISTINCT gm.' . $join['memberGuid'] . '), 0)) AS score',
        ];
        $group = [
            'g.' . $join['guildId'],
            'g.' . $join['guildName'],
            'g.' . $leaderGuid,
            'leader.' . $characterName,
            'leader.' . $characterRace,
        ];
        $result = $connection->table($join['guildTable'] . ' g')
            ->select(implode(', ', $select), false)
            ->join(
                $join['memberTable'] . ' gm',
                'gm.' . $join['memberGuildId'] . ' = g.' . $join['guildId'],
                'inner',
                false,
            )
            ->join(
                $characters . ' leader',
                'leader.' . $characterGuid . ' = g.' . $leaderGuid,
                'inner',
                false,
            )
            ->join(
                $achievements . ' ca',
                'ca.' . $achievementGuid . ' = gm.' . $join['memberGuid'],
                'left',
                false,
            )
            ->groupBy(implode(', ', $group), false)
            ->orderBy('score', 'DESC', false)
            ->limit($limit)
            ->get();

        if (!$result instanceof BaseResult) {
            throw $this->queryFailure($connection, $definition);
        }

        $guilds = [];
        foreach (array_slice($result->getResultArray(), 0, $limit) as $row) {
            $guildId = $this->positiveInteger($row['guildId'] ?? null);
            $leaderGuidValue = $this->positiveInteger($row['leaderGuid'] ?? null);
            $leaderRace = $this->positiveInteger($row['leaderRace'] ?? null);
            $score = $this->nonNegativeInteger($row['score'] ?? null);
            $name = $this->safeText($row['name'] ?? null);
            $leaderName = $this->safeText($row['leaderName'] ?? null);
            if ($guildId === null || $leaderGuidValue === null || $leaderRace === null || $score === null || $name === '' || $leaderName === '') {
                continue;
            }
            $guilds[] = [
                'guildId' => $guildId,
                'name' => $name,
                'leaderGuid' => $leaderGuidValue,
                'leaderName' => $leaderName,
                'faction' => CharacterFaction::forRace($leaderRace),
                'score' => $score,
            ];
        }

        return $guilds;
    }

    /** @return list<string> */
    private function playerSelect(CoreDefinition $definition): array
    {
        return array_map(
            static fn (string $field): string => 'c.' . $definition->column('characters', $field) . ' AS ' . $field,
            self::PLAYER_FIELDS,
        );
    }

    /**
     * @return array{memberTable: string, memberGuid: string, memberGuildId: string, guildTable: string, guildId: string, guildName: string}|null
     */
    private function guildJoin(CoreDefinition $definition): ?array
    {
        foreach ([['guild_member', 'guid'], ['guild_member', 'guildid'], ['guild', 'guildid'], ['guild', 'name']] as [$table, $column]) {
            if (!$definition->hasTable($table) || !$definition->hasColumn($table, $column)) {
                return null;
            }
        }

        return [
            'memberTable' => $definition->table('guild_member'),
            'memberGuid' => $definition->column('guild_member', 'guid'),
            'memberGuildId' => $definition->column('guild_member', 'guildid'),
            'guildTable' => $definition->table('guild'),
            'guildId' => $definition->column('guild', 'guildid'),
            'guildName' => $definition->column('guild', 'name'),
        ];
    }

    private function supportsAchievements(CoreDefinition $definition): bool
    {
        return $definition->hasTable('character_achievement')
            && $definition->hasColumn('character_achievement', 'guid')
            && $definition->hasColumn('character_achievement', 'achievement');
    }

    private function hasDistinctDailyKills(CoreDefinition $definition): bool
    {
        if (
            !$definition->hasColumn('characters', 'todayKills')
            || !$definition->hasColumn('characters', 'yesterdayKills')
            || !$definition->hasColumn('characters', 'totalKills')
        ) {
            return false;
        }

        return count(array_unique([
            $definition->column('characters', 'todayKills'),
            $definition->column('characters', 'yesterdayKills'),
            $definition->column('characters', 'totalKills'),
        ])) === 3;
    }

    /** @return list<array<string, int|string>> */
    private function normalizePlayers(BaseResult|false $result, int $limit): array
    {
        if (!$result instanceof BaseResult) {
            throw new RuntimeException('The emulator ranking query failed.');
        }

        $players = [];
        foreach (array_slice($result->getResultArray(), 0, $limit) as $row) {
            $guid = $this->positiveInteger($row['guid'] ?? null);
            $level = $this->positiveInteger($row['level'] ?? null);
            $class = $this->positiveInteger($row['class'] ?? null);
            $race = $this->positiveInteger($row['race'] ?? null);
            $gender = $this->nonNegativeInteger($row['gender'] ?? null);
            $score = $this->nonNegativeInteger($row['score'] ?? null);
            $name = $this->safeText($row['name'] ?? null);
            $guild = $this->safeText($row['guild'] ?? null);
            if ($guid === null || $level === null || $class === null || $race === null || $gender === null || $score === null || $name === '') {
                continue;
            }
            $players[] = compact('guid', 'name', 'level', 'class', 'race', 'gender', 'score', 'guild');
        }

        return $players;
    }

    private function queryFailure(BaseConnection $connection, CoreDefinition $definition): RuntimeException
    {
        $error = $connection->error();
        $message = is_string($error['message'] ?? null) && $error['message'] !== ''
            ? $error['message']
            : 'Unknown database error.';

        return new RuntimeException(sprintf('%s ranking query failed: %s', $definition->slug, $message));
    }

    private function positiveInteger(mixed $value): ?int
    {
        $integer = $this->nonNegativeInteger($value);

        return $integer !== null && $integer > 0 ? $integer : null;
    }

    private function nonNegativeInteger(mixed $value): ?int
    {
        if (!is_int($value) && !(is_string($value) && ctype_digit($value))) {
            return null;
        }
        $value = (int) $value;

        return $value >= 0 && $value <= 4_294_967_295 ? $value : null;
    }

    private function safeText(mixed $value): string
    {
        if (!is_string($value)) {
            return '';
        }
        $value = preg_replace('/[\x00-\x1F\x7F]/u', '', trim($value)) ?? '';

        return mb_substr($value, 0, 64, 'UTF-8');
    }
}
