<?php

namespace FusionGen\Http;

/** Detects a safe application base URL from the active web request. */
final class RequestBaseUrlDetector
{
    /**
     * Validates and normalizes an operator-controlled absolute base URL.
     *
     * @return array{baseURL: string, hostname: string}|null
     */
    public function fromConfigured(string $baseUrl): ?array
    {
        $baseUrl = trim($baseUrl);
        if ($baseUrl === '' || strlen($baseUrl) > 2_048) {
            return null;
        }

        try {
            $parts = parse_url($baseUrl);
        } catch (\ValueError) {
            return null;
        }

        if (!is_array($parts) || !$this->hasValidConfiguredParts($parts)) {
            return null;
        }

        $scheme = strtolower((string) $parts['scheme']);
        $hostname = strtolower(trim((string) $parts['host'], '[]'));
        if (!$this->isValidHostname($hostname)) {
            return null;
        }

        $host = str_contains($hostname, ':') ? '[' . $hostname . ']' : $hostname;
        $authority = $host . (isset($parts['port']) ? ':' . $parts['port'] : '');
        $path = $this->configuredPath((string) ($parts['path'] ?? ''));
        if ($path === null) {
            return null;
        }

        return [
            'baseURL' => $scheme . '://' . $authority . $path,
            'hostname' => $hostname,
        ];
    }

    /**
     * @param array<string, mixed> $server
     *
     * @return array{baseURL: string, hostname: string}|null
     */
    public function detect(array $server): ?array
    {
        $authority = $this->authority($server);
        if ($authority === null) {
            return null;
        }

        try {
            $parts = parse_url('http://' . $authority);
        } catch (\ValueError) {
            return null;
        }

        if (!is_array($parts) || !$this->hasValidParts($parts)) {
            return null;
        }

        $hostname = strtolower(trim((string) $parts['host'], '[]'));
        if (!$this->isValidHostname($hostname)) {
            return null;
        }

        return [
            'baseURL' => $this->scheme($server)
                . '://'
                . $authority
                . $this->basePath($server),
            'hostname' => $hostname,
        ];
    }

    /**
     * Detects a fallback URL only from the web server's configured name.
     * The request Host header is intentionally ignored.
     *
     * @param array<string, mixed> $server
     *
     * @return array{baseURL: string, hostname: string}|null
     */
    public function detectTrusted(array $server): ?array
    {
        unset($server['HTTP_HOST']);

        return $this->detect($server);
    }

    /** @param array<string, mixed> $server */
    private function authority(array $server): ?string
    {
        $authority = trim((string) ($server['HTTP_HOST'] ?? ''));
        if ($authority === '') {
            $authority = trim((string) ($server['SERVER_NAME'] ?? ''));
            $port = filter_var(
                $server['SERVER_PORT'] ?? null,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1, 'max_range' => 65535]],
            );

            if ($authority !== '' && is_int($port) && !in_array($port, [80, 443], true)) {
                $authority .= ':' . $port;
            }
        }

        if (
            $authority === ''
            || strlen($authority) > 261
            || preg_match('/[\x00-\x20\x7f\/?#@\\\\]/', $authority) === 1
        ) {
            return null;
        }

        return $authority;
    }

    /** @param array<string, mixed> $parts */
    private function hasValidParts(array $parts): bool
    {
        if (!isset($parts['host'])) {
            return false;
        }

        foreach (['user', 'pass', 'path', 'query', 'fragment'] as $forbidden) {
            if (isset($parts[$forbidden]) && $parts[$forbidden] !== '') {
                return false;
            }
        }

        return !isset($parts['port'])
            || is_int($parts['port']) && $parts['port'] >= 1 && $parts['port'] <= 65535;
    }

    /** @param array<string, mixed> $parts */
    private function hasValidConfiguredParts(array $parts): bool
    {
        if (
            !isset($parts['scheme'], $parts['host'])
            || !in_array(strtolower((string) $parts['scheme']), ['http', 'https'], true)
        ) {
            return false;
        }

        foreach (['user', 'pass', 'query', 'fragment'] as $forbidden) {
            if (array_key_exists($forbidden, $parts)) {
                return false;
            }
        }

        return !isset($parts['port'])
            || is_int($parts['port']) && $parts['port'] >= 1 && $parts['port'] <= 65535;
    }

    private function isValidHostname(string $hostname): bool
    {
        return filter_var($hostname, FILTER_VALIDATE_IP) !== false
            || filter_var($hostname, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false;
    }

    private function configuredPath(string $path): ?string
    {
        if ($path === '' || $path === '/') {
            return '/';
        }

        $segments = [];
        foreach (explode('/', trim($path, '/')) as $segment) {
            $decoded = rawurldecode($segment);
            if (
                $decoded === ''
                || $decoded === '.'
                || $decoded === '..'
                || str_contains($decoded, '/')
                || str_contains($decoded, '\\')
                || preg_match('/[\x00-\x1f\x7f]/', $decoded) === 1
            ) {
                return null;
            }

            $segments[] = rawurlencode($decoded);
        }

        return $segments === [] ? '/' : '/' . implode('/', $segments) . '/';
    }

    /** @param array<string, mixed> $server */
    private function scheme(array $server): string
    {
        $https = strtolower(trim((string) ($server['HTTPS'] ?? '')));
        $requestScheme = strtolower(trim((string) ($server['REQUEST_SCHEME'] ?? '')));

        if (
            in_array($https, ['1', 'on'], true)
            || $requestScheme === 'https'
            || (string) ($server['SERVER_PORT'] ?? '') === '443'
        ) {
            return 'https';
        }

        return 'http';
    }

    /** @param array<string, mixed> $server */
    private function basePath(array $server): string
    {
        $scriptName = str_replace('\\', '/', (string) ($server['SCRIPT_NAME'] ?? ''));
        $directory = str_replace('\\', '/', dirname($scriptName));
        if ($directory === '/' || $directory === '.' || $directory === '') {
            return '/';
        }

        $segments = [];
        foreach (explode('/', trim($directory, '/')) as $segment) {
            $decoded = rawurldecode($segment);
            if ($decoded === '' || $decoded === '.' || $decoded === '..') {
                continue;
            }

            $segments[] = rawurlencode($decoded);
        }

        return $segments === [] ? '/' : '/' . implode('/', $segments) . '/';
    }
}
