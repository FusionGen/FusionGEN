<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$module = $root . '/modules/sidebox_online_players_extended';
$manifest = json_decode((string) file_get_contents($module . '/manifest.json'), true, 512, JSON_THROW_ON_ERROR);
$configurationFields = require $module . '/Config/Configuration.php';

if (($manifest['permissions']['view']['default'] ?? null) !== true) {
    throw new RuntimeException('Extended online players sidebox must retain its public view permission.');
}

$configuration = require $module . '/Config/OnlinePlayers.php';
if ($configuration !== ['bar_height' => 20, 'auto_refresh' => true, 'refresh_interval' => 20]) {
    throw new RuntimeException('Extended online players defaults must remain operator-owned Config values.');
}

foreach (['bar_height', 'auto_refresh', 'refresh_interval'] as $key) {
    if (($configurationFields[$key]['file'] ?? null) !== 'Config/OnlinePlayers.php') {
        throw new RuntimeException('Every extended online players option must retain its Config file ownership.');
    }
}
if (isset($manifest['configuration'])) {
    throw new RuntimeException('Extended online players manifest must not contain module configuration.');
}

$reader = (string) file_get_contents($module . '/Infrastructure/RealmPopulationReader.php');
foreach (['EmulatorRegistry::for', "query('sidebox_online_population')", "query('sidebox_server_uptime')", 'sidebox_extended_population_', 'save($key, $snapshot, 20)'] as $expected) {
    if (!str_contains($reader, $expected)) {
        throw new RuntimeException('Extended online players must use cached explicit emulator queries: ' . $expected);
    }
}
foreach (['->table('] as $forbidden) {
    if (str_contains($reader, $forbidden)) {
        throw new RuntimeException('Extended online players must not retain generic uptime or schema assumptions.');
    }
}

$controller = (string) file_get_contents($module . '/Controllers/SideboxOnlinePlayersExtendedController.php');
foreach (['implements AutoRouteController', 'getFragment', 'validateData(', 'canViewPlacement(', 'Cache-Control'] as $expected) {
    if (!str_contains($controller, $expected)) {
        throw new RuntimeException('The native AJAX fragment endpoint is incomplete: ' . $expected);
    }
}
if (!str_contains((string) file_get_contents($module . '/Infrastructure/ExtendedStatusView.php'), "'?id=' . \$placementId")) {
    throw new RuntimeException('Extended sidebox fragment URL must carry its placement ID.');
}

$template = (string) file_get_contents($module . '/Views/sidebox.tpl');
$javascript = (string) file_get_contents($module . '/Assets/js/sidebox.js');
foreach (['data-refresh-url', 'data-sidebox-online-players-extended-loading', 'data-sidebox-online-players-extended-error'] as $expected) {
    if (!str_contains($template, $expected)) {
        throw new RuntimeException('The extended sidebox must retain its safe Smarty AJAX refresh: ' . $expected);
    }
}
foreach (['fetch(url', "credentials: 'same-origin'", 'DOMParser', 'replaceChildren'] as $expected) {
    if (!str_contains($javascript, $expected)) {
        throw new RuntimeException('The extended sidebox AJAX asset is incomplete: ' . $expected);
    }
}
if (!str_contains($javascript, 'refresh();')) {
    throw new RuntimeException('The extended sidebox must load its own initial content.');
}
if (str_contains($template, '<script') || str_contains($javascript, 'innerHTML')) {
    throw new RuntimeException('Extended sidebox refresh must be CSP-compatible and avoid unsafe HTML sinks.');
}

$definitions = glob($root . '/app/FusionGen/Emulators/Definitions/*.php');
if ($definitions === false || count($definitions) !== 23) {
    throw new RuntimeException('Expected one explicit emulator definition for every supported core.');
}
foreach ($definitions as $definition) {
    if (!str_contains((string) file_get_contents($definition), "'sidebox_online_population'")) {
        throw new RuntimeException('Every emulator definition must own its extended online population query.');
    }
    if (!str_contains((string) file_get_contents($definition), "'sidebox_server_uptime'")) {
        throw new RuntimeException('Every emulator definition must own its server uptime query.');
    }
}

foreach ([
    '/application/modules/sidebox_online_players_extended/controllers/Online_players_extended.php',
    '/application/modules/sidebox_online_players_extended/controllers/Status.php',
    '/application/modules/sidebox_online_players_extended/views/status.tpl',
    '/application/modules/sidebox_online_players_extended/views/status_wrapper.tpl',
    '/application/modules/sidebox_online_players_extended/config/server_online_players.php',
    '/application/modules/sidebox_online_players_extended/manifest.json',
] as $legacy) {
    if (file_exists($root . $legacy)) {
        throw new RuntimeException('Legacy extended online players file remains: ' . $legacy);
    }
}

echo "Extended online players sidebox contract passed.\n";
