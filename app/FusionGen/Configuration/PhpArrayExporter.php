<?php

namespace FusionGen\Configuration;

use InvalidArgumentException;

/** Exports configuration values as readable PHP using short array syntax. */
final class PhpArrayExporter
{
    public static function export(mixed $value, int $level = 0): string
    {
        if (!is_array($value)) {
            if ($value === null || is_bool($value) || is_int($value) || is_float($value) || is_string($value)) {
                return var_export($value, true);
            }

            throw new InvalidArgumentException('Only scalar, null and array configuration values can be exported.');
        }
        if ($value === []) {
            return '[]';
        }

        $indent = str_repeat('    ', $level);
        $entryIndent = str_repeat('    ', $level + 1);
        $list = array_is_list($value);
        $entries = [];
        foreach ($value as $key => $entry) {
            $keyExpression = $list ? '' : self::export($key) . ' => ';
            $entries[] = $entryIndent . $keyExpression . self::export($entry, $level + 1);
        }

        return '[' . PHP_EOL
            . implode(',' . PHP_EOL, $entries) . ',' . PHP_EOL
            . $indent . ']';
    }
}
