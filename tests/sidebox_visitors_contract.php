<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$module = $root . '/modules/sidebox_visitors';
$manifest = json_decode(
    (string) file_get_contents($module . '/manifest.json'),
    true,
    512,
    JSON_THROW_ON_ERROR,
);
$configurationFields = require $module . '/Config/Configuration.php';
$configuration = require $module . '/Config/Visitors.php';

if (($manifest['permissions']['view']['default'] ?? null) !== true || isset($manifest['roles'])) {
    throw new RuntimeException('Visitor sidebox view permission metadata is incomplete.');
}
if (isset($manifest['configuration'], $manifest['enabled'], $manifest['routeProvider'], $manifest['namespace'])) {
    throw new RuntimeException('Visitor sidebox state or configuration leaked into manifest.json.');
}
if ($configuration !== ['online_window_seconds' => 300, 'refresh_interval' => 60, 'max_members' => 50]) {
    throw new RuntimeException('Visitor sidebox operator defaults changed unexpectedly.');
}
foreach (array_keys($configuration) as $field) {
    if (($configurationFields[$field]['file'] ?? null) !== 'Config/Visitors.php') {
        throw new RuntimeException('Visitor configuration ownership is invalid: ' . $field);
    }
}

$migration = (string) file_get_contents($root . '/app/Database/Migrations/2026-08-21-000001_CreateVisitorPresence.php');
$repository = (string) file_get_contents($module . '/Infrastructure/VisitorPresenceRepository.php');
$tracker = (string) file_get_contents($module . '/Services/VisitorPresenceTracker.php');
$events = (string) file_get_contents($module . '/Config/Events.php');
$autoloader = (string) file_get_contents($root . '/app/FusionGen/Modules/ModuleAutoloader.php');
$localeFilter = (string) file_get_contents($root . '/app/Filters/LocaleFilter.php');
$controller = (string) file_get_contents($module . '/Controllers/SideboxVisitorsController.php');
$theme = (string) file_get_contents($root . '/app/FusionGen/Themes/ThemePageRenderer.php');

foreach (['fg_visitor_presence', 'session_key', 'account_id', 'last_seen', "addKey('last_seen')"] as $expected) {
    if (!str_contains($migration, $expected)) {
        throw new RuntimeException('Visitor presence migration is incomplete: ' . $expected);
    }
}
foreach (['ON DUPLICATE KEY UPDATE', 'COUNT(DISTINCT account_id)', "where('last_seen <'", 'profile.nickname'] as $expected) {
    if (!str_contains($repository, $expected)) {
        throw new RuntimeException('Visitor presence query contract is incomplete: ' . $expected);
    }
}
foreach (['hash_hmac(', 'hash_equals(', 'session_id()', 'writeInterval', 'identity->current()'] as $expected) {
    if (!str_contains($tracker, $expected)) {
        throw new RuntimeException('Visitor presence privacy or throttle contract is incomplete: ' . $expected);
    }
}
foreach (['ModuleEventProvider', 'fusiongen.httpRequest', 'text/html', 'isAJAX()'] as $expected) {
    if (!str_contains($events . $autoloader . $localeFilter, $expected)) {
        throw new RuntimeException('Automatic module event convention is incomplete: ' . $expected);
    }
}
foreach (['implements AutoRouteController', 'getStatus', 'validateData(', 'canViewPlacement(', 'Cache-Control', 'Vary'] as $expected) {
    if (!str_contains($controller, $expected)) {
        throw new RuntimeException('Visitor AJAX endpoint is incomplete: ' . $expected);
    }
}
foreach (['sideboxStyleUrls', 'sideboxScriptUrls', 'optionalStyle', 'optionalScript'] as $expected) {
    if (!str_contains($theme, $expected)) {
        throw new RuntimeException('Sidebox asset convention is incomplete: ' . $expected);
    }
}
foreach (['ci_sessions', 'unserialize(', 'ip_address', 'user_agent', "like('data'"] as $forbidden) {
    if (str_contains($repository . $tracker . $events, $forbidden)) {
        throw new RuntimeException('Visitor sidebox retains sensitive legacy session handling: ' . $forbidden);
    }
}

$englishKeys = array_keys(require $module . '/Language/en/SideboxVisitors.php');
sort($englishKeys);
foreach (['en', 'fr', 'es', 'ro', 'de'] as $locale) {
    $path = $module . '/Language/' . $locale . '/SideboxVisitors.php';
    $keys = array_keys(require $path);
    sort($keys);
    if ($keys !== $englishKeys || !str_contains((string) file_get_contents($path), 'return $lang;')) {
        throw new RuntimeException('Visitor sidebox language keys differ for locale: ' . $locale);
    }
}

$template = (string) file_get_contents($module . '/Views/sidebox.tpl');
$javascript = (string) file_get_contents($module . '/Assets/js/sidebox.js');
foreach (['fetch(', 'DOMParser', 'replaceChildren', "credentials: 'same-origin'", 'visibilityState'] as $expected) {
    if (!str_contains($javascript, $expected)) {
        throw new RuntimeException('Visitor sidebox AJAX contract is incomplete: ' . $expected);
    }
}
$view = (string) file_get_contents($module . '/Infrastructure/VisitorPresenceView.php');
if (!str_contains($view, "'?id=' . \$placementId")) {
    throw new RuntimeException('Visitor status URL must carry its placement ID.');
}
foreach (['refresh(false);', 'data-sidebox-visitors-loading', 'data-sidebox-visitors-error'] as $expected) {
    if (!str_contains($javascript . $template, $expected)) {
        throw new RuntimeException('Visitor sidebox must load its own initial content: ' . $expected);
    }
}
if (str_contains($template, '<script') || str_contains($javascript, 'innerHTML')) {
    throw new RuntimeException('Visitor sidebox must remain CSP-safe and avoid unsafe HTML sinks.');
}

foreach ([
    '/application/modules/sidebox_visitors',
    '/application/language/english/sidebox_visitors.php',
    '/application/language/french/sidebox_visitors.php',
    '/application/language/spanish/sidebox_visitors.php',
    '/application/language/romanian/sidebox_visitors.php',
] as $legacy) {
    if (file_exists($root . $legacy)) {
        throw new RuntimeException('Legacy visitor sidebox resource remains: ' . $legacy);
    }
}

echo 'Visitor sidebox contract passed.' . PHP_EOL;
