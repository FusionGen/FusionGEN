<?php

declare(strict_types=1);

namespace FusionGen\Assets;

/** Validates and normalizes the operator-controlled static-asset CDN origin. */
final class CdnUrlPolicy
{
    public static function normalize(string $url): ?string
    {
        $url = trim($url);
        if ($url === '') {
            return '';
        }
        if (strlen($url) > 2048 || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        $parts = parse_url($url);
        if (!is_array($parts)) {
            return null;
        }

        foreach (['user', 'pass', 'query', 'fragment'] as $forbidden) {
            if (array_key_exists($forbidden, $parts)) {
                return null;
            }
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));
        $port = $parts['port'] ?? null;
        if (
            $scheme !== 'https'
            || $host === ''
            || filter_var($host, FILTER_VALIDATE_IP) !== false
            || filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false
            || !str_contains($host, '.')
            || str_ends_with($host, '.')
            || ($port !== null && $port !== 443)
        ) {
            return null;
        }

        $path = (string) ($parts['path'] ?? '');
        if (
            $path !== ''
            && (
                preg_match('#^/[A-Za-z0-9._~!$&\'()*+,;=:@%/-]*$#', $path) !== 1
                || preg_match('/%(?![A-Fa-f0-9]{2})/', $path) === 1
            )
        ) {
            return null;
        }
        $decodedPath = rawurldecode($path);
        if (str_contains($decodedPath, '//') || str_contains($decodedPath, '\\')) {
            return null;
        }
        foreach (explode('/', $decodedPath) as $segment) {
            if ($segment === '.' || $segment === '..') {
                return null;
            }
        }

        return 'https://' . $host . rtrim($path, '/');
    }

    public static function isValid(string $url): bool
    {
        return self::normalize($url) !== null;
    }
}
