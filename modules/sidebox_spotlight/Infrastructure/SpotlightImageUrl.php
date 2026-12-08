<?php

declare(strict_types=1);

namespace Modules\SideboxSpotlight\Infrastructure;

/** Allows local image paths and HTTPS hostnames without enabling active URL schemes. */
final class SpotlightImageUrl
{
    private const LOCAL_PATH = '#^/[A-Za-z0-9][A-Za-z0-9_./-]*\.(?:gif|jpe?g|png|webp)$#iD';

    public function __construct(private readonly string $baseUrl)
    {
    }

    /** @return array{url: string, origin: string}|null */
    public function normalize(string $value): ?array
    {
        $value = trim($value);
        if ($value === '') {
            return ['url' => '', 'origin' => ''];
        }
        if (strlen($value) > 255 || preg_match('/[\x00-\x1F\x7F]/', $value) === 1) {
            return null;
        }

        if (str_starts_with($value, '/')) {
            if (
                str_contains($value, '..')
                || str_contains($value, '%')
                || preg_match(self::LOCAL_PATH, $value) !== 1
            ) {
                return null;
            }

            return [
                'url' => rtrim($this->baseUrl, '/') . $value,
                'origin' => '',
            ];
        }

        if (filter_var($value, FILTER_VALIDATE_URL) === false) {
            return null;
        }
        $parts = parse_url($value);
        if (!is_array($parts)) {
            return null;
        }

        $host = strtolower((string) ($parts['host'] ?? ''));
        if (
            strtolower((string) ($parts['scheme'] ?? '')) !== 'https'
            || $host === ''
            || $host === 'localhost'
            || str_ends_with($host, '.local')
            || filter_var($host, FILTER_VALIDATE_IP) !== false
            || preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/D', $host) !== 1
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['port'])
            || isset($parts['fragment'])
        ) {
            return null;
        }

        return ['url' => $value, 'origin' => 'https://' . $host];
    }
}
