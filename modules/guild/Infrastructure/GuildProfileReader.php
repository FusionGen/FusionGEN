<?php

namespace Modules\Guild\Infrastructure;

use CodeIgniter\Cache\CacheInterface;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\BaseResult;
use FusionGen\Emulators\CoreDefinition;
use FusionGen\Emulators\EmulatorRegistry;
use FusionGen\Realms\RealmCharacterDatabase;
use FusionGen\Realms\RealmDescriptor;
use RuntimeException;
use Throwable;

/** Reads and caches a guild profile from one configured characters database. */
final class GuildProfileReader
{
    private const CACHE_TTL = 300;
    private const MAX_MEMBERS = 1000;

    public function __construct(
        private readonly RealmCharacterDatabase $characters,
        private readonly CacheInterface $cache,
    ) {
    }

    /** @return array{guild: array<string, mixed>, members: list<array<string, mixed>>}|null */
    public function profile(RealmDescriptor $realm, int $guildId): ?array
    {
        if ($guildId <= 0) {
            return null;
        }

        $key = 'guild_profile_' . $realm->cacheIdentity() . '_' . $guildId;
        $cached = $this->cache->get($key);
        if (is_array($cached) || $cached === '__missing__') {
            return $cached === '__missing__' ? null : $cached;
        }

        try {
            $definition = EmulatorRegistry::for($realm->emulator);
            if (
                !$definition->hasQuery('get_guild')
                || !$definition->hasQuery('get_guild_members')
            ) {
                return null;
            }

            $connection = $this->characters->connection($realm);
            $guildResult = $connection->query(
                $definition->query('get_guild'),
                [$guildId],
            );
            if (!$guildResult instanceof BaseResult) {
                throw new RuntimeException('The selected emulator rejected the guild query.');
            }

            $guildRow = $guildResult->getRowArray();
            if (!is_array($guildRow)) {
                $this->cache->save($key, '__missing__', self::CACHE_TTL);

                return null;
            }

            $guild = [
                'id' => (int) ($guildRow['guildid'] ?? 0),
                'name' => (string) ($guildRow['guildName'] ?? ''),
                'leader_id' => (int) ($guildRow['leaderguid'] ?? 0),
                'motd' => (string) ($guildRow['motd'] ?? ''),
                'info' => (string) ($guildRow['info'] ?? ''),
                'createdate' => (string) ($guildRow['createdate'] ?? ''),
                'level' => $definition->hasColumn('guild', 'level')
                    && is_numeric($guildRow['level'] ?? null)
                        ? max(0, (int) $guildRow['level'])
                        : null,
                'experience' => $definition->hasColumn('guild', 'experience')
                    && is_numeric($guildRow['experience'] ?? null)
                        ? max(0, (int) $guildRow['experience'])
                        : null,
            ];

            $memberResult = $connection->query(
                rtrim($definition->query('get_guild_members'), "; \t\n\r\0\x0B") . ' LIMIT ?',
                [$guildId, self::MAX_MEMBERS],
            );
            if (!$memberResult instanceof BaseResult) {
                throw new RuntimeException('The selected emulator rejected the guild-member query.');
            }

            $members = $memberResult->getResultArray();
            $members = $this->applyZones($connection, $definition, $members);
            $members = array_map(
                static fn (array $member): array => $member + [
                    'rank_name' => (string) ($member['rname'] ?? ''),
                ],
                $members,
            );
        } catch (Throwable $exception) {
            throw new RuntimeException(
                'Guild data is unavailable.',
                0,
                $exception,
            );
        }

        $profile = ['guild' => $guild, 'members' => $members];
        $this->cache->save($key, $profile, self::CACHE_TTL);

        return $profile;
    }

    /**
     * @param list<array<string, mixed>> $members
     * @return list<array<string, mixed>>
     */
    private function applyZones(
        BaseConnection $connection,
        CoreDefinition $definition,
        array $members,
    ): array {
        if (
            !$definition->hasTable('characters')
            || !$definition->hasColumn('characters', 'guid')
            || !$definition->hasColumn('characters', 'zone')
        ) {
            return $members;
        }

        $guids = array_values(array_unique(array_filter(
            array_map(
                static fn (array $member): int => (int) ($member['guid'] ?? 0),
                $members,
            ),
            static fn (int $guid): bool => $guid > 0,
        )));
        if ($guids === []) {
            return $members;
        }

        $guidColumn = $definition->column('characters', 'guid');
        $zoneColumn = $definition->column('characters', 'zone');
        try {
            $rows = $connection
                ->table($definition->table('characters'))
                ->select($guidColumn . ' AS guid, ' . $zoneColumn . ' AS zone')
                ->whereIn($guidColumn, $guids)
                ->get()
                ->getResultArray();
        } catch (Throwable $exception) {
            log_message('warning', 'Guild member zones are unavailable: {type}', [
                'type' => $exception::class,
            ]);

            return $members;
        }

        $zones = [];
        foreach ($rows as $row) {
            $guid = (int) ($row['guid'] ?? 0);
            if ($guid > 0) {
                $zones[$guid] = (int) ($row['zone'] ?? 0);
            }
        }

        foreach ($members as &$member) {
            $member['zone'] = $zones[(int) ($member['guid'] ?? 0)] ?? 0;
        }
        unset($member);

        return $members;
    }
}
