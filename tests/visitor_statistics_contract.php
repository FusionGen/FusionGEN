<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$module = $root . '/modules/admin';
$migration = (string) file_get_contents(
    $root . '/app/Database/Migrations/2026-08-26-000001_CreateDailyVisitorStatistics.php',
);
$repository = (string) file_get_contents(
    $module . '/Infrastructure/VisitorStatisticsRepository.php',
);
$tracker = (string) file_get_contents($module . '/Services/DailyVisitorTracker.php');
$operations = (string) file_get_contents($module . '/Infrastructure/AdminOperationsRepository.php');
$controller = (string) file_get_contents($module . '/Controllers/OperationsAdminController.php');
$events = (string) file_get_contents($module . '/Config/Events.php');
$services = (string) file_get_contents($module . '/Config/Services.php');
$template = (string) file_get_contents($module . '/Views/operations_index.tpl');
$javascript = (string) file_get_contents($root . '/themes/admin/Assets/js/admin.js')
    . (string) file_get_contents($root . '/modules/admin/Assets/js/admin.js');
$installSchema = (string) file_get_contents($root . '/install/SQL/database.sql');

foreach ([
    'fg_daily_visitors',
    'visit_date',
    'visitor_key',
    'first_seen',
    "addKey(['visit_date', 'visitor_key'], true)",
    "dropTable('visitor_log', true)",
] as $expected) {
    if (!str_contains($migration, $expected)) {
        throw new RuntimeException('Visitor-statistics migration is incomplete: ' . $expected);
    }
}
foreach (['hash_hmac(', 'inet_pton(', 'getIPAddress()', "'text/html'", 'isAJAX()'] as $expected) {
    if (!str_contains($tracker, $expected)) {
        throw new RuntimeException('Pseudonymous visitor tracking is incomplete: ' . $expected);
    }
}
foreach (['INSERT IGNORE', 'dailySeries(', 'monthlySeries(', "DATE_FORMAT(visit_date, '%Y-%m')", 'CacheInterface', 'CACHE_TTL', '$this->cache->save('] as $expected) {
    if (!str_contains($repository, $expected)) {
        throw new RuntimeException('Bounded visitor-statistics queries are incomplete: ' . $expected);
    }
}
foreach (['dailyVisitorTracker', 'visitorStatistics', 'fusiongen.httpRequest', "service('fusionDataCache')"] as $expected) {
    if (!str_contains($services . $events, $expected)) {
        throw new RuntimeException('Visitor-statistics module wiring is incomplete: ' . $expected);
    }
}
foreach ([
    "select('presence.account_id, presence.last_seen, profile.nickname')",
    "where('presence.last_seen >=', time() - 1800)",
    "where('last_seen <', time() - 7200)",
] as $expected) {
    if (!str_contains($operations, $expected)) {
        throw new RuntimeException('Native presence timestamp handling is incomplete: ' . $expected);
    }
}
if (str_contains($operations, 'presence.last_seen_at')) {
    throw new RuntimeException('Admin presence queries still reference the nonexistent last_seen_at column.');
}
foreach (['disableVisitorGraph', 'visitorGraph()', 'showVisitorGraph'] as $expected) {
    if (!str_contains($controller, $expected)) {
        throw new RuntimeException('Visitor graph configuration is not active: ' . $expected);
    }
}
foreach (['data-visitor-chart', 'data-admin-chart-canvas', '<canvas', '$text.visitorStatistics', '$text.monthly', '$text.daily'] as $expected) {
    if (!str_contains($template, $expected)) {
        throw new RuntimeException('Accessible visitor graph markup is incomplete: ' . $expected);
    }
}
if (
    !str_contains($template, 'class="card admin-visitor-chart mb-3"')
    || str_contains($template, 'admin-card-structured admin-visitor-chart')
) {
    throw new RuntimeException('Visitor statistics must retain the visible dashboard card surface.');
}
foreach (['data-visitor-chart-selector', 'panel.hidden', 'addEventListener'] as $expected) {
    if (!str_contains($javascript, $expected)) {
        throw new RuntimeException('Visitor graph interaction is incomplete: ' . $expected);
    }
}
if (str_contains($javascript, 'innerHTML') || str_contains($template, '<script')) {
    throw new RuntimeException('Visitor graph must remain CSP-safe and avoid unsafe HTML sinks.');
}
if (!str_contains($installSchema, 'CREATE TABLE `fg_daily_visitors`')
    || str_contains($installSchema, 'CREATE TABLE `visitor_log`')
) {
    throw new RuntimeException('Fresh installations must use the privacy-preserving visitor schema.');
}
foreach (['en', 'fr', 'es', 'ro', 'de'] as $locale) {
    $phrases = require $module . '/Language/' . $locale . '/Admin.php';
    foreach (['visitorStatistics', 'monthly', 'daily', 'visits'] as $key) {
        if (!is_string($phrases[$key] ?? null) || trim($phrases[$key]) === '') {
            throw new RuntimeException('Visitor graph translation is missing: ' . $locale . '.' . $key);
        }
    }
}

echo 'Visitor statistics contract passed.' . PHP_EOL;
