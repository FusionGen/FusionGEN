<?php

namespace FusionGen\Localization;

use InvalidArgumentException;

/** Converts legacy-style phrase and file names to a validated CI4 language key. */
final class LanguagePhrase
{
    public static function key(string $id, string $file): string
    {
        if (preg_match('/^[a-z][a-z0-9_]*$/i', $id) !== 1 || preg_match('/^[a-z][a-z0-9_-]*$/i', $file) !== 1) {
            throw new InvalidArgumentException('Language phrase identifier is invalid.');
        }

        $file = str_replace(['-', '_'], ' ', strtolower($file));
        $file = str_replace(' ', '', ucwords($file));

        return $file . '.' . $id;
    }

    public static function fullKey(string $key): string
    {
        if (preg_match('/^[A-Za-z][A-Za-z0-9_]*(?:\.[A-Za-z][A-Za-z0-9_]*)*$/', $key) !== 1) {
            throw new InvalidArgumentException('Language key is invalid.');
        }

        return $key;
    }
}
