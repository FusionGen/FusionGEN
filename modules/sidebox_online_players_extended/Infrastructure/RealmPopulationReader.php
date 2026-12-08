<?php

namespace Modules\SideboxOnlinePlayersExtended\Infrastructure;

use CodeIgniter\Cache\CacheInterface;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\BaseResult;
use FusionGen\Emulators\EmulatorRegistry;
use FusionGen\Realms\RealmCharacterDatabase;
use FusionGen\Realms\RealmDescriptor;
use FusionGen\Realms\RealmStatusReader;
use Throwable;

/** Cached online faction counts from the explicit query owned by each emulator definition. */
final class RealmPopulationReader
{
    public function __construct(
        private readonly RealmCharacterDatabase $characters,
        private readonly BaseConnection $account,
        private readonly RealmStatusReader $status,
        private readonly CacheInterface $cache,
    ) {
    }

    /** @return array{online: bool, total: int|null, alliance: int|null, horde: int|null, uptime: int|null} */
    public function snapshot(RealmDescriptor $realm): array
    {
        $key = 'sidebox_extended_population_' . $realm->cacheIdentity();
        $cached = $this->cache->get($key);
        if ($this->valid($cached)) {
            return $cached;
        }

        $snapshot = [
            'online' => $this->status->isOnline($realm),
            'total' => null,
            'alliance' => null,
            'horde' => null,
            'uptime' => null,
        ];
        if ($snapshot['online']) {
            $snapshot = ['online' => true]
                + $this->population($realm)
                + ['uptime' => $this->uptime($realm)];
        }
        $this->cache->save($key, $snapshot, 20);

        return $snapshot;
    }

    private function uptime(RealmDescriptor $realm): ?int
    {
        try {
            $emulator = EmulatorRegistry::for($realm->emulator);
            if (!$emulator->hasQuery('sidebox_server_uptime')) {
                return null;
            }

            $result = $this->account->query(
                $emulator->query('sidebox_server_uptime'),
                [$realm->id],
            );
            if (!$result instanceof BaseResult) {
                return null;
            }

            $row = $result->getRowArray();
        } catch (Throwable $exception) {
            log_message('error', 'Server uptime for realm {realm} is unavailable: {message}', [
                'realm' => $realm->id,
                'message' => $exception->getMessage(),
            ]);

            return null;
        }

        if (!is_array($row)) {
            return null;
        }

        return $this->seconds($row['uptime'] ?? null);
    }

    /** @return array{total: int|null, alliance: int|null, horde: int|null} */
    private function population(RealmDescriptor $realm): array
    {
        try {
            $emulator = EmulatorRegistry::for($realm->emulator);
            if (!$emulator->hasQuery('sidebox_online_population')) {
                return ['total' => null, 'alliance' => null, 'horde' => null];
            }

            $result = $this->characters->connection($realm)
                ->query($emulator->query('sidebox_online_population'));
            if (!$result instanceof BaseResult) {
                return ['total' => null, 'alliance' => null, 'horde' => null];
            }

            $row = $result->getRowArray();
        } catch (Throwable $exception) {
            log_message('error', 'Extended online sidebox population for realm {realm} is unavailable: {message}', [
                'realm' => $realm->id,
                'message' => $exception->getMessage(),
            ]);

            return ['total' => null, 'alliance' => null, 'horde' => null];
        }

        if (!is_array($row)) {
            return ['total' => null, 'alliance' => null, 'horde' => null];
        }

        $total = $this->count($row['total'] ?? null);
        if ($total === null) {
            return ['total' => null, 'alliance' => null, 'horde' => null];
        }

        return [
            'total' => $total,
            'alliance' => min($total, $this->count($row['alliance'] ?? null) ?? 0),
            'horde' => min($total, $this->count($row['horde'] ?? null) ?? 0),
        ];
    }

    private function count(mixed $value): ?int
    {
        if (!is_int($value) && !is_string($value) && !is_float($value)) {
            return null;
        }

        return max(0, min(1000000, (int) $value));
    }

    private function seconds(mixed $value): ?int
    {
        if (!is_int($value) && !is_string($value) && !is_float($value)) {
            return null;
        }

        return max(0, (int) $value);
    }

    /** @phpstan-assert array{online: bool, total: int|null, alliance: int|null, horde: int|null, uptime: int|null} $value */
    private function valid(mixed $value): bool
    {
        return is_array($value)
            && is_bool($value['online'] ?? null)
            && $this->nullableCount($value['total'] ?? null)
            && $this->nullableCount($value['alliance'] ?? null)
            && $this->nullableCount($value['horde'] ?? null)
            && $this->nullableCount($value['uptime'] ?? null);
    }

    private function nullableCount(mixed $value): bool
    {
        return is_int($value) || $value === null;
    }
}
