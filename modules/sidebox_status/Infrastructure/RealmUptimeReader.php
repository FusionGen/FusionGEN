<?php

declare(strict_types=1);

namespace Modules\SideboxStatus\Infrastructure;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\BaseResult;
use CodeIgniter\Cache\CacheInterface;
use FusionGen\Emulators\EmulatorRegistry;
use FusionGen\Realms\RealmDescriptor;
use Throwable;

/** Reads the current server session instead of displaying a fixed uptime. */
final class RealmUptimeReader
{
    public function __construct(
        private readonly BaseConnection $account,
        private readonly CacheInterface $cache,
    ) {
    }

    public function seconds(RealmDescriptor $realm): ?int
    {
        $key = 'sidebox_realm_uptime_v1_' . $realm->cacheIdentity();
        try {
            $cached = $this->cache->get($key);
            if (is_int($cached)) {
                return $cached < 0 ? null : $cached;
            }
        } catch (Throwable) {
            // Optional caching must not prevent reading the configured database.
        }
        $seconds = null;
        try {
            $definition = EmulatorRegistry::for($realm->emulator);
            if ($definition->hasQuery('sidebox_server_uptime')) {
                $result = $this->account->query($definition->query('sidebox_server_uptime'), [$realm->id]);
                $row = $result instanceof BaseResult ? $result->getRowArray() : null;
                if (is_array($row) && is_numeric($row['uptime'] ?? null)) {
                    $seconds = max(0, (int) $row['uptime']);
                }
            }
        } catch (Throwable) {
            // Missing or unavailable uptime data must not hide the realm status.
        }
        try {
            $this->cache->save($key, $seconds ?? -1, 30);
        } catch (Throwable) {
            // Rendering remains available without a writable cache.
        }

        return $seconds;
    }
}
