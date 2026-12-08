<?php

declare(strict_types=1);

require __DIR__ . '/Support/render_bootstrap.php';

use FusionGen\Rendering\SmartyRenderer;

if (!function_exists('lang')) {
    function lang(string $key, array $arguments = []): string
    {
        return $arguments === [] ? $key : vsprintf($key, $arguments);
    }
}

require __DIR__ . '/../vendor/smarty/smarty/libs/Smarty.class.php';
require __DIR__ . '/../app/FusionGen/Localization/LanguagePhrase.php';
require __DIR__ . '/../app/FusionGen/Rendering/FusionGenSmartySecurity.php';
require __DIR__ . '/../app/FusionGen/Rendering/SmartyRenderer.php';

$root = __DIR__ . '/..';
$module = $root . '/modules/online';
$manifest = json_decode((string) file_get_contents($module . '/manifest.json'), true, 512, JSON_THROW_ON_ERROR);
$controller = (string) file_get_contents($module . '/Controllers/OnlineController.php');
$routes = (string) file_get_contents($module . '/Config/Routes.php');
$status = (string) file_get_contents($root . '/app/FusionGen/Realms/RealmStatusReader.php');
$players = (string) file_get_contents($root . '/app/FusionGen/Realms/RealmOnlinePlayerReader.php');

if (($manifest['permissions']['view']['default'] ?? null) !== true || isset($manifest['roles'])) {
    throw new RuntimeException('Online module must retain its public view permission without role metadata.');
}
foreach (["get('online'", "get('online/refresh'", 'permission:online.view'] as $expected) {
    if (!str_contains($routes, $expected)) {
        throw new RuntimeException('Online module route is missing: ' . $expected);
    }
}
foreach (['RealmStatusReader', 'RealmOnlinePlayerReader', 'WowCatalog', 'themePageRenderer'] as $expected) {
    if (!str_contains($controller, $expected)) {
        throw new RuntimeException('Online controller is missing native dependency: ' . $expected);
    }
}
foreach (['realm_port', 'fsockopen', '300'] as $expected) {
    if (!str_contains($status, $expected)) {
        throw new RuntimeException('Online realm status must preserve the cached realm-port check.');
    }
}
foreach (['column(\'characters\', \'guid\')', 'column(\'characters\', \'online\')', 'table(\'characters\')'] as $expected) {
    if (!str_contains($players, $expected)) {
        throw new RuntimeException('Online player reader lost a supported realm character query.');
    }
}
if (!str_contains($players, 'MAX_PLAYERS_PER_REALM = 500') || !str_contains($players, 'CACHE_TTL = 15')) {
    throw new RuntimeException('Online player reads must remain bounded and briefly cached.');
}
foreach (['MX_Controller', 'get_instance()', 'application/modules'] as $forbidden) {
    if (str_contains($controller . $status . $players, $forbidden)) {
        throw new RuntimeException('Online module must not use the CI3 runtime: ' . $forbidden);
    }
}
foreach (['en', 'fr', 'es', 'ro'] as $locale) {
    $language = (string) file_get_contents($module . '/Language/' . $locale . '/Online.php');
    if (!str_contains($language, '$lang[') || !str_contains($language, 'return $lang;')) {
        throw new RuntimeException('Online module requires $lang-style translations for ' . $locale . '.');
    }
}

$compile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fusiongen-online-' . bin2hex(random_bytes(8));
try {
    $output = (new SmartyRenderer($compile))->render($module . '/Views', 'players.tpl', [
        'locale' => 'en',
        'text' => array_fill_keys(['title', 'character', 'level', 'race', 'class', 'location', 'noPlayers', 'offline', 'viewProfile', 'noRealms', 'onlinePlayers', 'refresh'], 'Text'),
        'hasRealms' => true,
        'realms' => [['name' => 'Primary', 'id' => 1, 'online' => true, 'count' => 1, 'hasPlayers' => true, 'players' => [['url' => '/character/1/1', 'name' => 'Player', 'race' => 'Human', 'class' => 'Warrior', 'level' => 80, 'location' => 'Stormwind']]]],
    ]);
    if (!str_contains($output, 'Primary') || !str_contains($output, 'Stormwind')) {
        throw new RuntimeException('Online Smarty view did not render native realm data.');
    }
} finally {
    foreach (glob($compile . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
        unlink($file);
    }
    if (is_dir($compile)) {
        rmdir($compile);
    }
}

echo "Online module contract passed.\n";
