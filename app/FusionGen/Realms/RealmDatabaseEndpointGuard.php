<?php

namespace FusionGen\Realms;

use FusionGen\Http\NetworkEndpointPolicy;
use RuntimeException;

/** Fails fast before CI4's longer MySQL connection timeout is reached. */
final class RealmDatabaseEndpointGuard
{
    private const CONNECT_TIMEOUT_SECONDS = 3.0;

    public function assertReachable(string $hostname, int $port): void
    {
        $hostname = trim($hostname);
        if (
            !NetworkEndpointPolicy::isValidHostname($hostname)
            || $port < 1
            || $port > 65_535
        ) {
            throw new RuntimeException('Realm database endpoint is invalid.');
        }

        $socket = @stream_socket_client(
            'tcp://' . $this->socketHost($hostname) . ':' . $port,
            $errorCode,
            $errorMessage,
            self::CONNECT_TIMEOUT_SECONDS,
            STREAM_CLIENT_CONNECT,
        );
        if (!is_resource($socket)) {
            throw new RuntimeException('Realm database server is unavailable.');
        }

        fclose($socket);
    }

    private function socketHost(string $hostname): string
    {
        return filter_var($hostname, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false
            ? '[' . $hostname . ']'
            : $hostname;
    }
}
