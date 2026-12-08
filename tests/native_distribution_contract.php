<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$filters = (string) file_get_contents($root . '/app/Config/Filters.php');
$routes = (string) file_get_contents($root . '/modules/donate/Config/Routes.php');
foreach (['paypal', 'stripe', 'sellapp'] as $gateway) {
    $path = 'donate/' . $gateway . '/webhook';
    if (!str_contains($filters, "'" . $path . "'") || !str_contains($routes, "'" . $path . "'")) {
        throw new RuntimeException('A signed payment webhook must retain its CSRF exemption: ' . $gateway);
    }
}

$statisticsPath = $root . '/modules/realm_statistics/Config/RealmStatistics.php';
$statistics = is_file($statisticsPath) ? require $statisticsPath : [];
if (!empty($statistics['realm_races']) || !empty($statistics['live_server_configs'])) {
    throw new RuntimeException('Distribution defaults must not contain project races or game-server config paths.');
}
$countdown = require $root . '/modules/sidebox_countdown/Config/Countdown.php';
if ($countdown['target_timestamp'] !== 0) {
    throw new RuntimeException('The distributed countdown must not target a project-specific launch date.');
}
foreach ([
    'app/FusionGen/Wow/LocalItemIcon.php',
    'app/FusionGen/Realms/AuthRealmInfoReader.php',
    'modules/realm_statistics/Infrastructure/LiveServerSource.php',
    'modules/sidebox_status/Config/ServerInfo.php',
] as $removed) {
    if (is_file($root . '/' . $removed)) {
        throw new RuntimeException('A removed custom dependency must not remain in the distribution: ' . $removed);
    }
}
$item = (string) file_get_contents($root . '/modules/item/Controllers/ItemController.php');
if (str_contains($item, 'LocalItemIcon') || !str_contains($item, 'https://icons.wowdb.com/retail/large/')) {
    throw new RuntimeException('Native item views must not require manually exported Armory artwork.');
}
$uptime = (string) file_get_contents($root . '/modules/sidebox_status/Infrastructure/RealmUptimeReader.php');
foreach (['worldserver.conf', 'LiveServerSource', 'realm_statistics/Config'] as $coupling) {
    if (str_contains($uptime, $coupling)) {
        throw new RuntimeException('Status uptime must use native emulator mappings, not project infrastructure.');
    }
}
foreach ([
    'modules/sidebox_status/Assets/js/sidebox.js',
    'modules/realm_statistics/Assets/js/realm-statistics.js',
] as $script) {
    if (!is_file($root . '/' . $script)) {
        continue; // Optional modules are not included on every distribution branch.
    }
    if (str_contains((string) file_get_contents($root . '/' . $script), 'undying-')) {
        throw new RuntimeException('Theme-specific selectors must stay out of native module scripts.');
    }
}
if (!str_contains((string) file_get_contents($root . '/app/Config/AdminSecurity.php'), '$idleTimeoutSeconds = 1800;')
    || !str_contains((string) file_get_contents($root . '/app/Config/Session.php'), '$expiration = 7200;')) {
    throw new RuntimeException('Operator session tweaks must not replace the native security defaults.');
}

echo 'Native distribution contract passed (webhooks, neutral defaults and no custom asset/config dependencies).' . PHP_EOL;
