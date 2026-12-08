<?php

namespace Modules\SideboxStatus\Infrastructure;

use CodeIgniter\Cache\CacheInterface;
use CodeIgniter\Database\BaseConnection;
use FusionGen\Emulators\EmulatorRegistry;
use FusionGen\Realms\RealmCharacterDatabase;
use FusionGen\Realms\RealmDescriptor;
use FusionGen\Realms\RealmStatusReader;
use Throwable;

/** Cached realm population snapshots using each emulator's own character mapping. */
final class RealmPopulationReader
{
    public function __construct(
        private readonly BaseConnection $cms,
        private readonly RealmCharacterDatabase $characters,
        private readonly RealmStatusReader $status,
        private readonly CacheInterface $cache,
    ) {
    }

    /** @return array{online: bool, count: int|null, capacity: int} */
    public function snapshot(RealmDescriptor $realm): array
    {
        $key = 'sidebox_realm_population_' . $realm->cacheIdentity();
        $cached = $this->cache->get($key);
        if ($this->valid($cached)) {
            return $cached;
        }

        $snapshot = [
            'online' => $this->status->isOnline($realm),
            'count' => null,
            'capacity' => $this->capacity($realm),
        ];
        if ($snapshot['online']) {
            $snapshot['count'] = $this->count($realm);
        }
        $this->cache->save($key, $snapshot, 60);

        return $snapshot;
    }

    private function capacity(RealmDescriptor $realm): int
    {
        try {
            $row = $this->cms->table('realms')
                ->select('cap')
                ->where('id', $realm->id)
                ->limit(1)
                ->get()
                ->getRowArray();
        } catch (Throwable) {
            return 0;
        }

        return is_array($row) ? max(0, min(100000, (int) ($row['cap'] ?? 0))) : 0;
    }

    private function count(RealmDescriptor $realm): ?int
    {
        try {
            $emulator = EmulatorRegistry::for($realm->emulator);
            $row = $this->characters->connection($realm)
                ->table($emulator->table('characters'))
                ->selectCount($emulator->column('characters', 'guid'), 'population')
                ->where($emulator->column('characters', 'online'), 1)
                ->get()
                ->getRowArray();
        } catch (Throwable) {
            return null;
        }

        return is_array($row) ? max(0, (int) ($row['population'] ?? 0)) : null;
    }

    /** @phpstan-assert array{online: bool, count: int|null, capacity: int} $value */
    private function valid(mixed $value): bool
    {
        return is_array($value)
            && is_bool($value['online'] ?? null)
            && array_key_exists('count', $value)
            && (is_int($value['count']) || $value['count'] === null)
            && is_int($value['capacity'] ?? null);
    }
}
