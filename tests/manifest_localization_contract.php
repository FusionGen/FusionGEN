<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$locales = ['en', 'de', 'es', 'fr', 'ro'];

/** @return list<string> */
function displayedManifestKeys(array $manifest): array
{
    $keys = [$manifest['name'] ?? null, $manifest['description'] ?? null];
    foreach (($manifest['permissions'] ?? []) as $permission) {
        $keys[] = is_array($permission) ? ($permission['description'] ?? null) : null;
    }
    foreach (($manifest['admin'] ?? []) as $section) {
        if (!is_array($section)) {
            continue;
        }
        $keys[] = $section['label'] ?? null;
        foreach (($section['links'] ?? []) as $link) {
            $keys[] = is_array($link) ? ($link['label'] ?? null) : null;
        }
    }

    return array_values(array_filter($keys, 'is_string'));
}

function assertPackagePhrases(string $packageRoot, array $manifest, array $locales): void
{
    foreach (displayedManifestKeys($manifest) as $languageKey) {
        if (preg_match('/^[A-Za-z][A-Za-z0-9_]*\.[A-Za-z][A-Za-z0-9_]*$/', $languageKey) !== 1) {
            throw new RuntimeException('Displayed manifest text must be a flat language key: ' . $languageKey);
        }
        [$group, $phrase] = explode('.', $languageKey, 2);
        foreach ($locales as $locale) {
            $path = $packageRoot . '/Language/' . $locale . '/' . $group . '.php';
            if (!is_file($path)) {
                $path = dirname(__DIR__) . '/app/Language/' . $locale . '/' . $group . '.php';
            }
            if (!is_file($path)) {
                throw new RuntimeException('Missing manifest language file: ' . $path);
            }
            $phrases = require $path;
            if (!is_array($phrases) || !is_string($phrases[$phrase] ?? null) || $phrases[$phrase] === '') {
                throw new RuntimeException(sprintf('Missing manifest phrase %s for locale %s.', $languageKey, $locale));
            }
        }
    }
}

foreach (glob($root . '/modules/*/manifest.json') ?: [] as $manifestPath) {
    $manifest = json_decode((string) file_get_contents($manifestPath), true, 512, JSON_THROW_ON_ERROR);
    assertPackagePhrases(dirname($manifestPath), $manifest, $locales);
}
foreach (glob($root . '/themes/*/manifest.json') ?: [] as $manifestPath) {
    $manifest = json_decode((string) file_get_contents($manifestPath), true, 512, JSON_THROW_ON_ERROR);
    assertPackagePhrases(dirname($manifestPath), $manifest, $locales);
}

$resolver = (string) file_get_contents($root . '/app/FusionGen/Localization/ManifestTextResolver.php');
foreach (['readPackagePhrase', 'realpath(', 'is_link(', '262_144'] as $expected) {
    if (!str_contains($resolver, $expected)) {
        throw new RuntimeException('Disabled-package language resolution is missing hardening: ' . $expected);
    }
}
if (!function_exists('lang')) {
    function lang(string $key): string
    {
        return $key;
    }
}
require $root . '/app/FusionGen/Localization/ManifestTextResolver.php';
if (
    \FusionGen\Localization\ManifestTextResolver::resolve(
        'Icon.manifestName',
        'icon',
        $root . '/modules/icon',
        'de',
    ) !== 'Symbolanbieter'
) {
    throw new RuntimeException('A disabled package phrase must resolve without executing its language file.');
}

echo "Manifest localization contract passed.\n";
