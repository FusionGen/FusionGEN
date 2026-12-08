<?php

declare(strict_types=1);

$root = __DIR__ . '/..';
$sidebox = (string) file_get_contents($root . '/modules/sidebox_status/Sidebox.php');
$reader = (string) file_get_contents($root . '/modules/sidebox_status/Infrastructure/RealmPopulationReader.php');
$controller = (string) file_get_contents($root . '/modules/sidebox_status/Controllers/SideboxStatusController.php');
$view = (string) file_get_contents($root . '/modules/sidebox_status/Infrastructure/StatusView.php');
$javascript = (string) file_get_contents($root . '/modules/sidebox_status/Assets/js/sidebox.js');
$configuration = require $root . '/modules/sidebox_status/Config/Status.php';
$configurationFields = require $root . '/modules/sidebox_status/Config/Configuration.php';
$manifest = json_decode((string) file_get_contents($root . '/modules/sidebox_status/manifest.json'), true, 512, JSON_THROW_ON_ERROR);

foreach (['implements SideboxProvider', "module_service('sidebox_status', 'view')", 'sidebox($sidebox->id)'] as $expected) {
    if (!str_contains($sidebox, $expected)) {
        throw new RuntimeException('Native status sidebox is incomplete: ' . $expected);
    }
}
foreach (['EmulatorRegistry::for($realm->emulator)', "->table(\$emulator->table('characters'))", "->column('characters', 'online')", '->selectCount(', 'sidebox_realm_population_', '60'] as $expected) {
    if (!str_contains($reader, $expected)) {
        throw new RuntimeException('Realm population must be cached and use the configured emulator mapping.');
    }
}
foreach (['implements AutoRouteController', 'getRefresh()', 'validateData(', 'canViewPlacement(', 'setContentType', 'fragment()'] as $expected) {
    if (!str_contains($controller, $expected)) {
        throw new RuntimeException('Status sidebox must expose its opt-in AJAX endpoint.');
    }
}
foreach (['sidebox.tpl', 'fragment.tpl', "site_url('sidebox_status/refresh')", "'?id=' . \$placementId"] as $expected) {
    if (!str_contains($view, $expected)) {
        throw new RuntimeException('Status sidebox view service is incomplete: ' . $expected);
    }
}
foreach (['fetch(url', "credentials: 'same-origin'", 'DOMParser', 'replaceChildren'] as $expected) {
    if (!str_contains($javascript, $expected)) {
        throw new RuntimeException('Status sidebox external AJAX asset is incomplete: ' . $expected);
    }
}
foreach (['refresh();', 'data-sidebox-status-loading', 'data-sidebox-status-error'] as $expected) {
    if (!str_contains($javascript . (string) file_get_contents($root . '/modules/sidebox_status/Views/sidebox.tpl'), $expected)) {
        throw new RuntimeException('Status sidebox must load its own initial content: ' . $expected);
    }
}
if ($configuration !== ['auto_refresh' => true, 'refresh_interval' => 30]) {
    throw new RuntimeException('Status refresh defaults must remain operator-owned Config values.');
}
foreach (['auto_refresh', 'refresh_interval'] as $key) {
    if (($configurationFields[$key]['file'] ?? null) !== 'Config/Status.php') {
        throw new RuntimeException('Status refresh setting has lost Config file ownership: ' . $key);
    }
}
if (($manifest['permissions']['view']['default'] ?? null) !== true) {
    throw new RuntimeException('Status sidebox must preserve its public view permission.');
}
foreach ([
    '/application/modules/sidebox_status/controllers/Status.php',
    '/application/modules/sidebox_status/controllers/Status_refresh.php',
    '/application/modules/sidebox_status/views/ajax.tpl',
] as $legacy) {
    if (file_exists($root . $legacy)) {
        throw new RuntimeException('Legacy status sidebox artefact still exists: ' . $legacy);
    }
}

echo "Status sidebox contract passed.\n";
