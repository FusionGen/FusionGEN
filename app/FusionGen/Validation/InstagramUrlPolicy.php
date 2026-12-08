<?php

declare(strict_types=1);

namespace FusionGen\Validation;

/** Accepts only canonical public Instagram profile URLs. */
final class InstagramUrlPolicy
{
    public static function normalize(string $value): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }
        if (strlen($value) > 2048 || filter_var($value, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        $parts = parse_url($value);
        if (
            !is_array($parts)
            || strtolower((string) ($parts['scheme'] ?? '')) !== 'https'
            || !in_array(strtolower((string) ($parts['host'] ?? '')), ['instagram.com', 'www.instagram.com'], true)
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['port'])
            || isset($parts['query'])
            || isset($parts['fragment'])
        ) {
            return null;
        }

        $path = (string) ($parts['path'] ?? '');
        if (preg_match('#^/([A-Za-z0-9._]{1,30})/?$#D', $path, $matches) !== 1) {
            return null;
        }

        return 'https://www.instagram.com/' . $matches[1] . '/';
    }
}
