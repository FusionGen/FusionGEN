<?php

declare(strict_types=1);

use FusionGen\Wow\CharacterFaction;

require __DIR__ . '/../app/FusionGen/Wow/CharacterFaction.php';

$root = dirname(__DIR__);
$module = $root . '/modules/teleport';
$manifest = json_decode(
    (string) file_get_contents($module . '/manifest.json'),
    true,
    512,
    JSON_THROW_ON_ERROR,
);

foreach (['view', 'view_admin', 'add', 'edit', 'remove'] as $permission) {
    if (!isset($manifest['permissions'][$permission]) || !is_bool($manifest['permissions'][$permission]['default'] ?? null)) {
        throw new RuntimeException('Teleport permission metadata is incomplete: ' . $permission);
    }
}
if (
    isset($manifest['configuration'], $manifest['enabled'], $manifest['routeProvider'], $manifest['namespace'])
    || isset($manifest['roles'])
    || !isset($manifest['admin'])
) {
    throw new RuntimeException('Teleport manifest does not follow the native package convention.');
}

$routes = (string) file_get_contents($module . '/Config/Routes.php');
foreach (['teleport/submit', 'teleport/admin', 'permission:teleport.view', 'permission:teleport.remove', '->post('] as $expected) {
    if (!str_contains($routes, $expected)) {
        throw new RuntimeException('Teleport route contract is missing: ' . $expected);
    }
}
if (
    str_contains($routes, "->get('teleport/submit")
    || str_contains($routes, "->get('teleport/admin/(:num)/delete")
) {
    throw new RuntimeException('A teleport mutation is exposed through GET.');
}

$publicController = (string) file_get_contents($module . '/Controllers/TeleportController.php');
$adminController = (string) file_get_contents($module . '/Controllers/TeleportAdminController.php');
$repository = (string) file_get_contents($module . '/Infrastructure/TeleportLocationRepository.php');
$services = (string) file_get_contents($module . '/Config/Services.php');
$service = (string) file_get_contents($module . '/Services/TeleportService.php');
$guard = (string) file_get_contents($module . '/Services/TeleportRequestGuard.php');
foreach (['validateData(', 'request_key', 'csrf_hash()', 'identity->current()', 'Events::trigger'] as $expected) {
    if (!str_contains($publicController, $expected)) {
        throw new RuntimeException('Teleport public security contract is missing: ' . $expected);
    }
}
foreach (['$realmId = (int)', 'use ($realmId)', "is_array(\$realm['characters'] ?? null)"] as $expected) {
    if (!str_contains($publicController, $expected)) {
        throw new RuntimeException('Teleport character decoration is not realm-safe: ' . $expected);
    }
}
if (str_contains($publicController, "'character-tooltip/' . (int) \$realm['realmId']")) {
    throw new RuntimeException('The nested teleport character mapper reads an unavailable realm variable.');
}
foreach (['validateData(', 'is_natural_no_zero', 'is_finite(', 'max_vp_cost', 'new Permission(', 'Events::trigger'] as $expected) {
    if (!str_contains($adminController, $expected)) {
        throw new RuntimeException('Teleport administration validation is missing: ' . $expected);
    }
}
foreach ([
    'FOR UPDATE',
    'transBegin()',
    'transCommit()',
    'transRollback()',
    'EmulatorRegistry::for',
    "column('characters', 'account')",
    "column('characters', 'online')",
    'paidCurrencies > 1',
    'compensate(',
    'realmCommitted',
] as $expected) {
    if (!str_contains($service, $expected)) {
        throw new RuntimeException('Teleport transaction contract is missing: ' . $expected);
    }
}
if (str_contains($service, 'SELECT *')) {
    throw new RuntimeException('Teleport transactions must only lock and read required location columns.');
}
foreach (['random_bytes(32)', 'unset($requests[$token])', '$expiresAt >= $now', 'preg_match('] as $expected) {
    if (!str_contains($guard, $expected)) {
        throw new RuntimeException('Teleport one-use request guard is incomplete: ' . $expected);
    }
}
foreach (['CacheInterface', 'CACHE_KEY', 'cache->get(', 'cache->save(', 'cache->delete(', "service('fusionDataCache')"] as $expected) {
    if (!str_contains($repository . $services, $expected)) {
        throw new RuntimeException('Teleport location cache is incomplete: ' . $expected);
    }
}
if (
    CharacterFaction::forRace(52) !== 1
    || CharacterFaction::forRace(70) !== 2
    || !CharacterFaction::allows(1, 1)
    || CharacterFaction::allows(2, 1)
) {
    throw new RuntimeException('Teleport faction mapping is incomplete.');
}

$englishKeys = array_keys(require $module . '/Language/en/Teleport.php');
sort($englishKeys);
foreach (['en', 'fr', 'es', 'ro', 'de'] as $locale) {
    $path = $module . '/Language/' . $locale . '/Teleport.php';
    if (!is_file($path) || !str_contains((string) file_get_contents($path), 'return $lang;')) {
        throw new RuntimeException('Teleport language support is incomplete: ' . $locale);
    }
    $keys = array_keys(require $path);
    sort($keys);
    if ($keys !== $englishKeys) {
        throw new RuntimeException('Teleport language keys differ for locale: ' . $locale);
    }
}

$javascript = (string) file_get_contents($module . '/Assets/js/teleport.js');
foreach (['fetch(', 'FormData(', 'X-Requested-With', 'textContent', 'credentials:'] as $expected) {
    if (!str_contains($javascript, $expected)) {
        throw new RuntimeException('Teleport AJAX contract is missing: ' . $expected);
    }
}
foreach (['innerHTML', 'eval(', 'document.write('] as $forbidden) {
    if (str_contains($javascript, $forbidden)) {
        throw new RuntimeException('Teleport JavaScript has an unsafe sink: ' . $forbidden);
    }
}

if (is_dir($root . '/application/modules/teleport')) {
    $legacyFiles = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(
        $root . '/application/modules/teleport',
        FilesystemIterator::SKIP_DOTS,
    ));
    foreach ($legacyFiles as $legacyFile) {
        if ($legacyFile->isFile()) {
            throw new RuntimeException('The migrated teleport module retains CI3 files.');
        }
    }
}

echo 'Teleport module contract passed.' . PHP_EOL;
