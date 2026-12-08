<?php

namespace Modules\Ucp\Infrastructure;

use CodeIgniter\Cache\CacheInterface;
use FusionGen\Emulators\CoreDefinition;
use FusionGen\Emulators\EmulatorRegistry;
use FusionGen\Realms\RealmCharacterDatabase;
use FusionGen\Realms\RealmDescriptor;
use FusionGen\Realms\RealmRegistry;
use Throwable;

/** Reads a bounded per-account character list and caches only realm data. */
final class UcpCharacterReader
{
    private const CACHE_TTL = 60;
    private const MAX_CHARACTERS_PER_REALM = 100;

    public function __construct(
        private readonly RealmRegistry $realms,
        private readonly RealmCharacterDatabase $characters,
        private readonly CacheInterface $cache,
    ) {
    }

    /** @return list<array{realmId: int, realmName: string, characters: list<array<string, mixed>>}> */
    public function forAccount(int $accountId): array
    {
        if ($accountId <= 0) {
            return [];
        }

        $realms = $this->realms->all();
        $key = $this->cacheKey($accountId, $realms);
        $cached = $this->cache->get($key);
        if (is_array($cached)) {
            return $cached;
        }

        $result = [];
        foreach ($realms as $realm) {
            try {
                $definition = EmulatorRegistry::for($realm->emulator);
                $rows = $this->characters
                    ->connection($realm)
                    ->table($definition->table('characters'))
                    ->where(
                        $definition->column('characters', 'account'),
                        $accountId,
                    )
                    ->orderBy(
                        $definition->column('characters', 'level'),
                        'DESC',
                    )
                    ->orderBy(
                        $definition->column('characters', 'name'),
                        'ASC',
                    )
                    ->limit(self::MAX_CHARACTERS_PER_REALM)
                    ->get()
                    ->getResultArray();
                $rows = array_map(
                    fn (array $row): array => $this->normalizeCharacter($row, $definition),
                    $rows,
                );
            } catch (Throwable) {
                continue;
            }

            if ($rows !== []) {
                $result[] = [
                    'realmId' => $realm->id,
                    'realmName' => $realm->name,
                    'characters' => $rows,
                ];
            }
        }

        $this->cache->save($key, $result, self::CACHE_TTL);

        return $result;
    }

    public function invalidate(int $accountId): void
    {
        if ($accountId <= 0) {
            return;
        }

        try {
            $this->cache->delete($this->cacheKey($accountId, $this->realms->all()));
        } catch (Throwable $exception) {
            log_message('warning', 'UCP character cache invalidation failed: {type}', [
                'type' => $exception::class,
            ]);
        }
    }

    /** @param array<string, mixed> $character @return array<string, mixed> */
    private function normalizeCharacter(
        array $character,
        CoreDefinition $definition,
    ): array {
        foreach (['guid', 'name', 'race', 'class', 'gender', 'level', 'zone', 'online', 'money'] as $field) {
            if (!$definition->hasColumn('characters', $field)) {
                continue;
            }
            $source = $definition->column('characters', $field);
            $character[$field] = $character[$source] ?? null;
        }

        return $character;
    }

    /** @param list<RealmDescriptor> $realms */
    private function cacheKey(int $accountId, array $realms): string
    {
        $realmScope = hash('sha256', implode('|', array_map(
            static fn (RealmDescriptor $realm): string => $realm->cacheIdentity(),
            $realms,
        )));

        return 'ucp_characters_' . $accountId . '_' . $realmScope;
    }
}
