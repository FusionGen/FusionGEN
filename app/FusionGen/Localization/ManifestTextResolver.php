<?php

declare(strict_types=1);

namespace FusionGen\Localization;

/** Resolves manifest language keys without executing disabled package code. */
final class ManifestTextResolver
{
    public static function resolve(
        mixed $value,
        string $fallback = '',
        ?string $packageRoot = null,
        string $locale = 'en',
    ): string {
        if (!is_string($value) || $value === '') {
            return $fallback;
        }
        if (
            preg_match(
                '/^[A-Za-z][A-Za-z0-9_]*(?:\.[A-Za-z][A-Za-z0-9_]*)+$/',
                $value,
            ) === 1
        ) {
            $packagePhrase = self::readPackagePhrase($value, $packageRoot, $locale);
            if ($packagePhrase !== null) {
                return $packagePhrase;
            }

            $translated = (string) lang($value);
            if ($translated !== $value) {
                return $translated;
            }

            return $fallback;
        }

        return $value;
    }

    private static function readPackagePhrase(
        string $key,
        ?string $packageRoot,
        string $locale,
    ): ?string {
        if (
            $packageRoot === null
            || preg_match('/^[a-z]{2}$/', $locale) !== 1
        ) {
            return null;
        }
        [$group, $phrase] = array_pad(explode('.', $key, 2), 2, '');
        if (
            preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', $group) !== 1
            || preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', $phrase) !== 1
        ) {
            return null;
        }

        $root = realpath($packageRoot);
        if ($root === false || !is_dir($root) || is_link($packageRoot)) {
            return null;
        }
        foreach (array_unique([$locale, 'en']) as $candidateLocale) {
            $path = $root
                . DIRECTORY_SEPARATOR
                . 'Language'
                . DIRECTORY_SEPARATOR
                . $candidateLocale
                . DIRECTORY_SEPARATOR
                . $group
                . '.php';
            $resolved = realpath($path);
            if (
                $resolved === false
                || !is_file($resolved)
                || is_link($path)
                || !str_starts_with($resolved, $root . DIRECTORY_SEPARATOR)
                || filesize($resolved) > 262_144
            ) {
                continue;
            }
            $source = file_get_contents($resolved);
            if (!is_string($source)) {
                continue;
            }
            $pattern = '/\\$lang\\[\\s*\''
                . preg_quote($phrase, '/')
                . '\'\\s*\\]\\s*=\\s*\'((?:\\\\\\\\.|[^\'\\\\])*)\'\\s*;/u';
            if (preg_match($pattern, $source, $match) !== 1) {
                continue;
            }

            return str_replace(['\\\\', '\\\''], ['\\', '\''], $match[1]);
        }

        return null;
    }
}
