<?php

declare(strict_types=1);

namespace FusionGen\Modules;

use RuntimeException;

/** Normalizes structured configuration values shared by CI4 forms and file writes. */
final class ModuleConfigurationStructuredValue
{
    /** @param list<int> $requiredKeys */
    public static function integerMap(
        mixed $value,
        int $keyMinimum,
        int $keyMaximum,
        int $valueMinimum,
        int $valueMaximum,
        array $requiredKeys = [],
    ): string
    {
        if (!is_string($value) || strlen($value) > 2_000) {
            throw new RuntimeException('The module configuration contains an invalid integer map.');
        }

        $pairs = array_filter(
            array_map('trim', explode(',', $value)),
            static fn (string $pair): bool => $pair !== '',
        );
        if ($pairs === [] || count($pairs) > 100) {
            throw new RuntimeException('The module configuration integer map has an invalid size.');
        }

        $mapped = [];
        foreach ($pairs as $pair) {
            if (
                preg_match(
                    '/^((?:0|[1-9][0-9]{0,9})):((?:0|[1-9][0-9]{0,9}))$/D',
                    $pair,
                    $matches,
                ) !== 1
            ) {
                throw new RuntimeException('The module configuration contains an invalid integer map.');
            }
            $key = self::boundedInteger($matches[1], $keyMinimum, $keyMaximum);
            $entry = self::boundedInteger($matches[2], $valueMinimum, $valueMaximum);
            if (isset($mapped[$key])) {
                throw new RuntimeException('The module configuration integer map contains a duplicate key.');
            }
            $mapped[$key] = $entry;
        }

        if (array_diff($requiredKeys, array_keys($mapped)) !== []) {
            throw new RuntimeException('The module configuration integer map is incomplete.');
        }

        ksort($mapped, SORT_NUMERIC);

        return implode(',', array_map(
            static fn (int $key, int $entry): string => $key . ':' . $entry,
            array_keys($mapped),
            array_values($mapped),
        ));
    }

    public static function numericIdentifier(mixed $value, int $minimum, int $maximum): string
    {
        if (!is_string($value) && !is_int($value)) {
            throw new RuntimeException('The module configuration contains an invalid numeric identifier.');
        }

        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }
        $length = strlen($value);
        if (
            preg_match('/^[1-9][0-9]*$/D', $value) !== 1
            || $length < $minimum
            || $length > $maximum
        ) {
            throw new RuntimeException('The module configuration contains an invalid numeric identifier.');
        }

        return $value;
    }

    /** @param list<string> $allowedHosts */
    public static function trustedHttpsUrl(mixed $value, array $allowedHosts, int $maximum): string
    {
        if (!is_string($value)) {
            throw new RuntimeException('The module configuration contains an invalid trusted URL.');
        }

        $value = trim($value);
        if ($value === '') {
            return '';
        }
        if (strlen($value) > $maximum || filter_var($value, FILTER_VALIDATE_URL) === false) {
            throw new RuntimeException('The module configuration contains an invalid trusted URL.');
        }

        $parts = parse_url($value);
        if (
            !is_array($parts)
            || strtolower((string) ($parts['scheme'] ?? '')) !== 'https'
            || !in_array(strtolower((string) ($parts['host'] ?? '')), $allowedHosts, true)
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['port'])
            || isset($parts['query'])
            || isset($parts['fragment'])
        ) {
            throw new RuntimeException('The module configuration contains an invalid trusted URL.');
        }

        return $value;
    }

    private static function boundedInteger(string $value, int $minimum, int $maximum): int
    {
        $integer = filter_var($value, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => $minimum, 'max_range' => $maximum],
        ]);
        if ($integer === false) {
            throw new RuntimeException('The module configuration integer map is outside its allowed range.');
        }

        return $integer;
    }
}
