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

$module = __DIR__ . '/../modules/pvp_statistics';
$manifest = json_decode((string) file_get_contents($module . '/manifest.json'), true, 512, JSON_THROW_ON_ERROR);
$routes = (string) file_get_contents($module . '/Config/Routes.php');
$controller = (string) file_get_contents($module . '/Controllers/PvpStatisticsController.php');
$repository = (string) file_get_contents($module . '/Infrastructure/PvpStatisticsRepository.php');
$services = (string) file_get_contents($module . '/Config/Services.php');
$azerothcore = (string) file_get_contents(__DIR__ . '/../app/FusionGen/Emulators/Definitions/AzerothCore.php');
$cmangos = (string) file_get_contents(__DIR__ . '/../app/FusionGen/Emulators/Definitions/CMaNGOS.php');
$vmangos = (string) file_get_contents(__DIR__ . '/../app/FusionGen/Emulators/Definitions/VMaNGOS.php');
$connection = (string) file_get_contents(__DIR__ . '/../app/FusionGen/Realms/RealmCharacterDatabase.php');
$configurationFields = require $module . '/Config/Configuration.php';
$configuration = require $module . '/Config/PvpStatistics.php';

if (($manifest['permissions']['view']['default'] ?? null) !== true || isset($manifest['configuration']) || ($configurationFields['arena_teams_limit']['file'] ?? null) !== 'Config/PvpStatistics.php') {
    throw new RuntimeException('PvP statistics must retain its public permission and operator-owned PHP configuration.');
}
if ($configuration !== ['arena_teams_limit' => 3, 'hk_players_limit' => 10]) {
    throw new RuntimeException('PvP statistics defaults changed unexpectedly.');
}
foreach (["get('pvp_statistics'", "get('pvp_statistics/(:num)'", 'permission:pvp_statistics.view'] as $expected) {
    if (!str_contains($routes, $expected)) {
        throw new RuntimeException('Native PvP route is missing: ' . $expected);
    }
}
foreach (['realmStatusReader', 'isOnline($selected)', 'RealmRegistry', "module_service('pvp_statistics', 'statistics')", 'PvpStatisticsRepository', 'MX_Controller', 'get_instance()', 'application/modules'] as $expected) {
    $present = str_contains($controller, $expected);
    if (in_array($expected, ['MX_Controller', 'get_instance()', 'application/modules'], true) ? $present : !$present) {
        throw new RuntimeException('PvP controller has an invalid runtime dependency: ' . $expected);
    }
}
foreach (['realmCharacterDatabase', 'fusionDataCache', 'new PvpStatisticsRepository'] as $expected) {
    if (!str_contains($services, $expected)) {
        throw new RuntimeException('PvP module service is incomplete: ' . $expected);
    }
}
$statusReader = (string) file_get_contents(__DIR__ . '/../app/FusionGen/Realms/RealmStatusReader.php');
if (!str_contains($statusReader, 'CONNECT_TIMEOUT_SECONDS = 3.0')) {
    throw new RuntimeException('Offline realm checks must stop after three seconds.');
}
foreach (['Database::connect(', 'override_hostname_char', 'override_username_char', 'override_password_char', 'char_database'] as $expected) {
    if (!str_contains($connection, $expected)) {
        throw new RuntimeException('Character database connection must use existing realm configuration: ' . $expected);
    }
}
foreach (['EmulatorRegistry::for', 'pvp_arena_teams', 'pvp_team_members', 'pvp_honorable_kills', 'CACHE_TTL'] as $expected) {
    if (!str_contains($repository, $expected)) {
        throw new RuntimeException('PvP repository must resolve Core-owned queries: ' . $expected);
    }
}
foreach (['instanceof BaseResult', 'connection->error()', 'throw new RuntimeException'] as $expected) {
    if (!str_contains($repository, $expected)) {
        throw new RuntimeException('PvP query failures must be handled safely: ' . $expected);
    }
}
foreach (['arena_team', 'arena_team_member', 'totalKills'] as $expected) {
    if (!str_contains($azerothcore, $expected)) {
        throw new RuntimeException('AzerothCore lost its concrete PvP mapping: ' . $expected);
    }
}
if (!str_contains($cmangos, 'totalKills') || str_contains($cmangos, '\'pvp_arena_teams\'')) {
    throw new RuntimeException('CMaNGOS must expose only the PvP queries supported by its current schema.');
}
if (
    !str_contains($vmangos, 'honor_stored_hk AS kills')
    || str_contains($vmangos, 'honor_rank_points AS kills')
) {
    throw new RuntimeException('VMaNGOS honorable-kill statistics use the wrong column.');
}
foreach (['en', 'fr', 'es', 'ro'] as $locale) {
    $language = (string) file_get_contents($module . '/Language/' . $locale . '/PvpStatistics.php');
    if (!str_contains($language, '$lang[') || !str_contains($language, 'return $lang;')) {
        throw new RuntimeException('PvP statistics requires $lang-style translations for ' . $locale . '.');
    }
}

$compile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fusiongen-pvp-statistics-' . bin2hex(random_bytes(8));
try {
    $output = (new SmartyRenderer($compile))->render($module . '/Views', 'statistics.tpl', [
        'locale' => 'en',
        'text' => array_fill_keys(['title', 'realm', 'topKills', 'arena2', 'arena3', 'arena5', 'rank', 'character', 'level', 'kills', 'race', 'class', 'name', 'rating', 'members', 'noKills', 'no2', 'no3', 'no5', 'noRealms', 'unavailable', 'unsupported'], 'Text'),
        'hasRealms' => true,
        'realms' => [['id' => 1, 'name' => 'Primary', 'url' => '/pvp_statistics/1', 'selected' => true]],
        'selectedRealm' => 1,
        'unavailable' => false,
        'supported' => true,
        'hasHonorableKills' => true,
        'honorableKills' => [['rank' => 1, 'url' => '/character/1/1', 'name' => 'Player', 'level' => 80, 'kills' => 5, 'race' => 1, 'class' => 1]],
        'teams2Capabilities' => ['faction' => false, 'seasonWins' => false],
        'hasTeams2' => true,
        'hasTeams3' => false,
        'hasTeams5' => false,
        'teams2' => [['name' => 'Team', 'rating' => 1500, 'members' => [['url' => '/character/1/1', 'summary' => 'Summary', 'name' => 'Player']]]],
        'teams3' => [],
        'teams5' => [],
    ]);
    if (!str_contains($output, 'Player') || !str_contains($output, 'Team')) {
        throw new RuntimeException('PvP statistics Smarty view did not render native realm and team data.');
    }
} finally {
    foreach (glob($compile . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
        unlink($file);
    }
    if (is_dir($compile)) {
        rmdir($compile);
    }
}

echo 'PvP statistics module contract passed.' . PHP_EOL;
