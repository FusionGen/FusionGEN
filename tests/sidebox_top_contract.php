<?php

declare(strict_types=1);

require __DIR__ . '/Support/render_bootstrap.php';

use FusionGen\Emulators\EmulatorRegistry;
use FusionGen\Rendering\SmartyRenderer;
use Modules\SideboxTop\Infrastructure\TopRankingReader;

require dirname(__DIR__) . '/vendor/autoload.php';

$root = dirname(__DIR__);
$module = $root . '/modules/sidebox_top';
require_once $module . '/Infrastructure/TopRankingReader.php';
$required = [
    'manifest.json',
    'Sidebox.php',
    'Config/Configuration.php',
    'Config/Routes.php',
    'Config/Services.php',
    'Config/Top.php',
    'Controllers/TopController.php',
    'Infrastructure/TopConfiguration.php',
    'Infrastructure/TopRankingReader.php',
    'Views/sidebox.tpl',
    'Assets/css/sidebox.css',
    'Assets/js/sidebox.js',
    'Assets/images/faction-1.jpg',
    'Assets/images/faction-2.jpg',
];
foreach ($required as $file) {
    if (!is_file($module . '/' . $file)) {
        throw new RuntimeException('Top ranking module file is missing: ' . $file);
    }
}
if (count(glob($module . '/Assets/images/stats/*.gif') ?: []) < 90) {
    throw new RuntimeException('Top ranking race and class images were not migrated.');
}

$manifest = json_decode(
    (string) file_get_contents($module . '/manifest.json'),
    true,
    512,
    JSON_THROW_ON_ERROR,
);
if (
    ($manifest['name'] ?? null) !== 'SideboxTop.manifestName'
    || ($manifest['permissions']['view']['default'] ?? null) !== true
    || isset($manifest['roles'])
) {
    throw new RuntimeException('Top ranking permission metadata is invalid.');
}
foreach (['config', 'configuration', 'enabled', 'routeProvider'] as $forbidden) {
    if (array_key_exists($forbidden, $manifest)) {
        throw new RuntimeException('Top ranking manifest contains runtime configuration.');
    }
}

$metadata = require $module . '/Config/Configuration.php';
if (
    array_keys($metadata) !== ['player_limit', 'cache_seconds', 'realm_ids']
    || ($metadata['realm_ids']['type'] ?? null) !== 'integer_list'
) {
    throw new RuntimeException('Top ranking module configuration is incomplete.');
}
foreach ($metadata as $definition) {
    if (($definition['file'] ?? null) !== 'Config/Top.php') {
        throw new RuntimeException('Top ranking settings must remain in Config/Top.php.');
    }
}

$sidebox = (string) file_get_contents($module . '/Sidebox.php');
$controller = (string) file_get_contents($module . '/Controllers/TopController.php');
$reader = (string) file_get_contents($module . '/Infrastructure/TopRankingReader.php');
$routes = (string) file_get_contents($module . '/Config/Routes.php');
$template = (string) file_get_contents($module . '/Views/sidebox.tpl');
$javascript = (string) file_get_contents($module . '/Assets/js/sidebox.js');
$css = (string) file_get_contents($module . '/Assets/css/sidebox.css');

foreach (["module_service('sidebox_top', 'configuration')", "site_url('sidebox_top/realm/'", 'smartyRenderer'] as $expected) {
    if (!str_contains($sidebox, $expected)) {
        throw new RuntimeException('Top ranking sidebox shell is incomplete: ' . $expected);
    }
}
if (!str_contains($sidebox, "'?placement=' . \$sidebox->id")) {
    throw new RuntimeException('Top ranking URLs must carry their sidebox placement ID.');
}
if (str_contains($sidebox, 'rankings(') || str_contains($sidebox, 'realmCharacterDatabase')) {
    throw new RuntimeException('Top ranking sidebox blocks initial page rendering with realm queries.');
}
foreach ([
    "'sidebox_top/realm/(:num)'",
    'TopController::realm/$1',
    'permission:sidebox_top.view',
] as $expected) {
    if (!str_contains($routes, $expected)) {
        throw new RuntimeException('Top ranking AJAX route is incomplete: ' . $expected);
    }
}
foreach ([
    "module_service('sidebox_top', 'rankings')",
    'validateData(',
    'canViewPlacement(',
    'configuration->realm($id)',
    'setJSON(',
    "'X-Content-Type-Options', 'nosniff'",
    "'Cache-Control', 'private, max-age=60'",
] as $expected) {
    if (!str_contains($controller, $expected)) {
        throw new RuntimeException('Top ranking controller is incomplete: ' . $expected);
    }
}
foreach ([
    "table('characters')",
    "column('characters', 'totalKills')",
    "hasTable('character_achievement')",
    "table('guild_member')",
    'instanceof BaseResult',
    'NULLIF(',
    'cache->save(',
] as $expected) {
    if (!str_contains($reader, $expected)) {
        throw new RuntimeException('Top ranking reader contract is incomplete: ' . $expected);
    }
}
foreach (['SELECT *', 'character_achievement`', 'getResultArray() on false'] as $forbidden) {
    if (str_contains($reader, $forbidden)) {
        throw new RuntimeException('Top ranking reader bypasses emulator mappings: ' . $forbidden);
    }
}

$supportedAchievements = [
    'azerothcore',
    'azerothcore_old',
    'cmangos',
    'mangos_three',
    'skyfire',
    'skyfire_old',
    'trinity',
    'trinity_bfa',
    'trinity_cata',
    'trinity_cataclassic',
    'trinity_cata_preservation',
    'trinity_df',
    'trinity_legion',
    'trinity_mid',
    'trinity_old',
    'trinity_sl',
    'trinity_tww',
    'trinity_wotlkclassic',
];
foreach (EmulatorRegistry::slugs() as $slug) {
    $definition = EmulatorRegistry::for($slug);
    $supports = $definition->hasTable('character_achievement');
    if ($supports !== in_array($slug, $supportedAchievements, true)) {
        throw new RuntimeException($slug . ' has incorrect achievement support metadata.');
    }
    if ($supports && (
        !$definition->hasColumn('character_achievement', 'guid')
        || !$definition->hasColumn('character_achievement', 'achievement')
    )) {
        throw new RuntimeException($slug . ' achievement mappings are incomplete.');
    }
}

$reflection = (new ReflectionClass(TopRankingReader::class))->newInstanceWithoutConstructor();
$daily = new ReflectionMethod($reflection, 'hasDistinctDailyKills');
if ($daily->invoke($reflection, EmulatorRegistry::for('vmangos')) !== false) {
    throw new RuntimeException('VMaNGOS must not present honor rank points as three distinct periods.');
}
if ($daily->invoke($reflection, EmulatorRegistry::for('trinity')) !== true) {
    throw new RuntimeException('Trinity daily PvP mappings were not detected.');
}

foreach (['data-sidebox-top', 'data-top-type', 'data-top-period', 'data-top-realm', 'data-top-list'] as $expected) {
    if (!str_contains($template, $expected)) {
        throw new RuntimeException('Top ranking Smarty shell is incomplete: ' . $expected);
    }
}
foreach (['<script', 'style=', 'onclick=', 'onchange=', 'href="javascript:', 'nofilter'] as $forbidden) {
    if (stripos($template, $forbidden) !== false) {
        throw new RuntimeException('Top ranking Smarty contains unsafe inline behavior: ' . $forbidden);
    }
}
foreach (['fetch(', 'AbortController', '4500', 'textContent', 'replaceChildren', 'same-origin', 'localStorage'] as $expected) {
    if (!str_contains($javascript, $expected)) {
        throw new RuntimeException('Top ranking JavaScript is incomplete: ' . $expected);
    }
}
foreach (['innerHTML', 'insertAdjacentHTML', 'document.write', 'eval('] as $unsafe) {
    if (str_contains($javascript, $unsafe)) {
        throw new RuntimeException('Top ranking JavaScript contains an unsafe DOM sink: ' . $unsafe);
    }
}
foreach (['sidebox-top__row', 'sidebox-top__periods', 'sidebox-top__types', 'sidebox-top__realm'] as $selector) {
    if (!str_contains($css, $selector)) {
        throw new RuntimeException('Top ranking CSS is incomplete: ' . $selector);
    }
}

$keys = null;
foreach (['en', 'fr', 'es', 'ro', 'de'] as $locale) {
    $language = require $module . '/Language/' . $locale . '/SideboxTop.php';
    if (!is_array($language) || in_array('', $language, true)) {
        throw new RuntimeException('Top ranking language is incomplete: ' . $locale);
    }
    if ($keys !== null && array_keys($language) !== $keys) {
        throw new RuntimeException('Top ranking language keys differ: ' . $locale);
    }
    $keys = array_keys($language);
}

$compile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fusiongen-sidebox-top-' . bin2hex(random_bytes(8));
try {
    $output = (new SmartyRenderer($compile))->render(
        $module . '/Views',
        'sidebox.tpl',
        [
            'instanceId' => 'sidebox-top-1',
            'realms' => [['id' => 1, 'name' => 'Realm <One>', 'url' => '/sidebox_top/realm/1']],
            'hasRealms' => true,
            'hasMultipleRealms' => false,
            'text' => array_fill_keys([
                'noRealms', 'loading', 'unavailable', 'pvp', 'achievements', 'guilds',
                'todayKills', 'yesterdayKills', 'totalKills', 'kills', 'points', 'leader',
                'noPlayers', 'noGuilds', 'chooseRealm', 'chooseRanking', 'level',
            ], '<Text>'),
        ],
        false,
    );
    if (!str_contains($output, 'Realm &lt;One&gt;') || str_contains($output, 'Realm <One>')) {
        throw new RuntimeException('Top ranking Smarty output is not escaped safely.');
    }
} finally {
    if (is_dir($compile)) {
        foreach (new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($compile, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        ) as $entry) {
            $entry->isDir() ? rmdir($entry->getPathname()) : unlink($entry->getPathname());
        }
        rmdir($compile);
    }
}

foreach (['MX_Controller', 'CI_Model', '$this->load->', 'application/modules'] as $legacy) {
    if (str_contains($sidebox . $controller . $reader, $legacy)) {
        throw new RuntimeException('Top ranking module contains legacy code: ' . $legacy);
    }
}

echo 'Top ranking sidebox contract passed.' . PHP_EOL;
