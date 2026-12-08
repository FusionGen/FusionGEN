<?php

namespace FusionGen\Realms;

use CodeIgniter\Cache\CacheInterface;
use CodeIgniter\Database\BaseConnection;
use FusionGen\Http\NetworkEndpointPolicy;

/** Preserves FusionGen's five-minute realm-port availability check. */
final class RealmStatusReader
{
    private const CONNECT_TIMEOUT_SECONDS = 3.0;

    public function __construct(
        private readonly BaseConnection $cms,
        private readonly CacheInterface $cache,
    ) {
    }

    public function isOnline(RealmDescriptor $realm): bool
    {
        $key = 'realm_status_' . $realm->cacheIdentity();
        $cached = $this->cache->get($key);
        if ($cached === 'yes' || $cached === 'no') {
            return $cached === 'yes';
        }

        $row = $this->cms->table('realms')->select('hostname, realm_port')->where('id', $realm->id)->limit(1)->get()->getRowArray();
        $hostname = is_array($row) && is_string($row['hostname'] ?? null) ? trim($row['hostname']) : '';
        $port = is_array($row) ? filter_var($row['realm_port'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]) : false;
        $online = false;

        if (NetworkEndpointPolicy::isValidHostname($hostname) && $port !== false) {
            $socket = @fsockopen(
                $this->socketHost($hostname),
                $port,
                $errorNumber,
                $errorMessage,
                self::CONNECT_TIMEOUT_SECONDS,
            );
            if (is_resource($socket)) {
                fclose($socket);
                $online = true;
            }
        }

        $this->cache->save($key, $online ? 'yes' : 'no', 300);

        return $online;
    }

    private function socketHost(string $hostname): string
    {
        return filter_var($hostname, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false
            ? '[' . $hostname . ']'
            : $hostname;
    }
}
