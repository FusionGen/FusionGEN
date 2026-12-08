<?php

declare(strict_types=1);

namespace FusionGen\Http;

/** Validates operator-managed network endpoint hosts without blocking private networks. */
final class NetworkEndpointPolicy
{
    public static function isValidHostname(string $hostname): bool
    {
        return $hostname !== ''
            && $hostname === trim($hostname)
            && strlen($hostname) <= 253
            && (
                filter_var($hostname, FILTER_VALIDATE_IP) !== false
                || filter_var(
                    $hostname,
                    FILTER_VALIDATE_DOMAIN,
                    FILTER_FLAG_HOSTNAME,
                ) !== false
            );
    }
}
