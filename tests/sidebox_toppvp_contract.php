<?php

declare(strict_types=1);

require __DIR__ . '/Support/render_bootstrap.php';

use FusionGen\Emulators\EmulatorRegistry;
use FusionGen\Realms\HonorableKillReader;
use FusionGen\Rendering\SmartyRenderer;

require dirname(__DIR__) . '/vendor/autoload.php';

$root = dirname(__DIR__);
$module = $root . '/modules/sidebox_toppvp';
$manifest = json_decode(
    (string) file_get_contents($module . '/manifest.json'),
    true,
    512,
    JSON_THROW_ON_ERROR,
);
$provider = (string) file_get_contents($module . '/Sidebox.php');
$controller = (string) file_get_contents($module . '/Controllers/TopPvpController.php');
$configuration = (string) file_get_contents($module . '/Infrastructure/TopPvpConfiguration.php');
$configurationMetadata = require $module . '/Config/Configuration.php';
$services = (string) file_get_contents($module . '/Config/Services.php');
$routes = (string) file_get_contents($module . '/Config/Routes.php');
$template = (string) file_get_contents($module . '/Views/sidebox.tpl');
$javascript = (string) file_get_contents($module . '/Assets/js/sidebox.js');
$css = (string) file_get_contents($module . '/Assets/css/sidebox.css');
$reader = (string) file_get_contents($root . '/app/FusionGen/Realms/HonorableKillReader.php');

if (
    ($manifest['name'] ?? null) !== 'SideboxToppvp.manifestName'
    || ($manifest['permissions']['view']['default'] ?? null) !== true
) {
    throw new RuntimeException('Top PvP must remain a permission-controlled native sidebox module.');
}
if (isset($manifest['configuration']) || isset($manifest['config'])) {
    throw new RuntimeException('Top PvP configuration must not be stored in manifest.json.');
}
if (
    ($configurationMetadata['pvp_players']['type'] ?? null) !== 'integer'
    || ($configurationMetadata['pvp_realms']['type'] ?? null) !== 'integer_list'
    || ($configurationMetadata['pvp_realms']['file'] ?? null) !== 'Config/TopPvp.php'
) {
    throw new RuntimeException('Top PvP operator configuration metadata is incomplete.');
}
foreach ([
    'configuredRealms',
    'playerLimit',
    'array_slice($configured, 0, 100)',
    '4_294_967_295',
] as $expected) {
    if (!str_contains($configuration, $expected)) {
        throw new RuntimeException('Top PvP configuration is not safely bounded: ' . $expected);
    }
}
if (!str_contains($provider, "'?placement=' . \$sidebox->id")) {
    throw new RuntimeException('Top PvP URLs must carry their sidebox placement ID.');
}
foreach ([
    "module_service('sidebox_toppvp', 'configuration')",
    "site_url('sidebox_toppvp/realm/'",
    'smartyRenderer',
] as $expected) {
    if (!str_contains($provider, $expected)) {
        throw new RuntimeException('Top PvP sidebox shell is incomplete: ' . $expected);
    }
}
if (str_contains($provider, 'topPlayers(') || str_contains($provider, 'honorableKillReader')) {
    throw new RuntimeException('Top PvP must not delay the initial page with realm database queries.');
}
foreach ([
    "'sidebox_toppvp/realm/(:num)'",
    'TopPvpController::realm/$1',
    'permission:sidebox_toppvp.view',
] as $expected) {
    if (!str_contains($routes, $expected)) {
        throw new RuntimeException('Top PvP AJAX route is incomplete: ' . $expected);
    }
}
foreach ([
    'honorableKillReader',
    'validateData(',
    'canViewPlacement(',
    'configuration->realm($id)',
    'configuration->playerLimit()',
    'setStatusCode($statusCode)',
    "'Cache-Control', 'private, max-age=30'",
    "'X-Content-Type-Options', 'nosniff'",
    'setJSON(',
] as $expected) {
    if (!str_contains($controller, $expected)) {
        throw new RuntimeException('Top PvP AJAX controller is incomplete: ' . $expected);
    }
}
foreach (['TopPvpConfiguration', "service('realmRegistry')", 'DIRECTORY_SEPARATOR', "'TopPvp.php'"] as $expected) {
    if (!str_contains($services, $expected)) {
        throw new RuntimeException('Top PvP module service is incomplete: ' . $expected);
    }
}
foreach (['data-toppvp-url', 'data-toppvp-loading', 'data-toppvp-players', 'data-toppvp-error'] as $expected) {
    if (!str_contains($template, $expected)) {
        throw new RuntimeException('Top PvP Smarty shell is incomplete: ' . $expected);
    }
}
if (str_contains($template, '<script') || str_contains($template, 'style=')) {
    throw new RuntimeException('Top PvP Smarty must not contain inline scripts or styles.');
}
foreach (['fetch(', 'AbortController', '4500', 'textContent', 'replaceChildren', 'same-origin'] as $expected) {
    if (!str_contains($javascript, $expected)) {
        throw new RuntimeException('Top PvP AJAX asset is incomplete: ' . $expected);
    }
}
foreach (['innerHTML', 'insertAdjacentHTML', 'document.write', 'eval('] as $unsafe) {
    if (str_contains($javascript, $unsafe)) {
        throw new RuntimeException('Top PvP JavaScript contains an unsafe DOM sink: ' . $unsafe);
    }
}
foreach (['sidebox-toppvp__players', 'sidebox-toppvp__loading', 'sidebox-toppvp__error'] as $selector) {
    if (!str_contains($css, $selector)) {
        throw new RuntimeException('Top PvP CSS is incomplete: ' . $selector);
    }
}
foreach (['normalizePlayers', 'CACHE_TTL', 'instanceof BaseResult', 'connection->error()'] as $expected) {
    if (!str_contains($reader, $expected)) {
        throw new RuntimeException('Top PvP shared reader is incomplete: ' . $expected);
    }
}

foreach (EmulatorRegistry::slugs() as $slug) {
    $definition = EmulatorRegistry::for($slug);
    $query = $definition->query('pvp_honorable_kills');
    foreach (['guid', 'name', 'level', 'race', 'class', 'gender', 'totalKills'] as $column) {
        if (stripos($query, $definition->column('characters', $column)) === false) {
            throw new RuntimeException($slug . ' Top PvP query ignores characters.' . $column . '.');
        }
    }
}

$readerInstance = (new ReflectionClass(HonorableKillReader::class))
    ->newInstanceWithoutConstructor();
$normalize = new ReflectionMethod($readerInstance, 'normalizePlayers');
$players = $normalize->invoke($readerInstance, [[
    'guid' => '7',
    'name' => "Player\x00",
    'level' => '80',
    'race' => '1',
    'class' => '2',
    'gender' => '0',
    'kills' => '99',
], [
    'guid' => 'invalid',
    'name' => 'Skipped',
    'level' => 80,
    'race' => 1,
    'class' => 2,
    'gender' => 0,
    'kills' => 99,
]], 5);
if (
    count($players) !== 1
    || $players[0]['guid'] !== 7
    || $players[0]['name'] !== 'Player'
    || $players[0]['kills'] !== 99
) {
    throw new RuntimeException('Top PvP reader did not normalize emulator results safely.');
}

foreach (['en', 'fr', 'es', 'ro', 'de'] as $locale) {
    $language = require $module . '/Language/' . $locale . '/SideboxToppvp.php';
    foreach (['noRealms', 'noStats', 'kills', 'loading', 'unavailable', 'invalidRealm', 'realms'] as $key) {
        if (!is_string($language[$key] ?? null) || $language[$key] === '') {
            throw new RuntimeException('Top PvP is missing ' . $locale . ' translation ' . $key . '.');
        }
    }
}

$compile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fusiongen-toppvp-' . bin2hex(random_bytes(8));
try {
    $output = (new SmartyRenderer($compile))->render($module . '/Views', 'sidebox.tpl', [
        'realms' => [['name' => 'Realm <One>', 'url' => '/sidebox_toppvp/realm/1']],
        'hasRealms' => true,
        'hasMultipleRealms' => false,
        'realmCount' => 1,
        'text' => [
            'noRealms' => 'No realms',
            'noStats' => 'No stats',
            'kills' => 'kills',
            'previous' => 'Previous',
            'next' => 'Next',
            'loading' => 'Loading',
            'unavailable' => 'Unavailable',
        ],
    ]);
    if (
        !str_contains($output, 'data-toppvp-url="/sidebox_toppvp/realm/1"')
        || !str_contains($output, 'Realm &lt;One&gt;')
        || str_contains($output, 'Realm <One>')
    ) {
        throw new RuntimeException('Top PvP Smarty shell did not render or escape safely.');
    }
} finally {
    foreach (glob($compile . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
        unlink($file);
    }
    if (is_dir($compile)) {
        rmdir($compile);
    }
}

foreach (['MX_Controller', 'CI_Model', 'get_instance()', '$_GET', '$_POST'] as $legacy) {
    if (str_contains($provider . $controller . $reader, $legacy)) {
        throw new RuntimeException('Top PvP retains a forbidden legacy API: ' . $legacy);
    }
}
if (is_dir($root . '/application/modules/sidebox_toppvp')) {
    throw new RuntimeException('The legacy Top PvP sidebox must be removed after migration.');
}

echo 'Top PvP sidebox contract passed.' . PHP_EOL;
