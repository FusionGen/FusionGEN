<?php

declare(strict_types=1);

$session = (string) file_get_contents(__DIR__ . '/../app/Config/Session.php');
foreach (['FileHandler::class', "'fusiongen_session'", "WRITEPATH . 'session'", 'public bool $regenerateDestroy = true'] as $expected) {
    if (!str_contains($session, $expected)) {
        throw new RuntimeException('Missing native secure session setting: ' . $expected);
    }
}
if (str_contains($session, 'DatabaseHandler::class')) {
    throw new RuntimeException('A completed installation must not switch away from its working filesystem session storage.');
}

$filters = (string) file_get_contents(__DIR__ . '/../app/Config/Filters.php');
if (!str_contains($filters, "'csrf'") || !str_contains($filters, "'auth' => AuthenticatedFilter::class")) {
    throw new RuntimeException('CI4 CSRF and authentication filters must be registered.');
}
if (preg_match('/public array \$required = \[(.*?)\n    \];/s', $filters, $required) !== 1 || str_contains($required[1], "'pagecache'")) {
    throw new RuntimeException('Page caching must never be a global filter for session-dependent responses.');
}

$cache = (string) file_get_contents(__DIR__ . '/../app/Config/Cache.php');
if (!str_contains($cache, 'public array $cacheStatusCodes = [200];')) {
    throw new RuntimeException('Page caching must reject error responses.');
}

$cleanup = (string) file_get_contents(__DIR__ . '/../app/Database/Migrations/2026-09-03-000001_RemoveRedundantRuntimeTables.php');
$loginCleanup = (string) file_get_contents(__DIR__ . '/../app/Database/Migrations/2026-09-03-000002_DropLegacyFailedLogins.php');
$schema = (string) file_get_contents(__DIR__ . '/../install/SQL/database.sql');
foreach (['fg_sessions', 'ci_sessions'] as $table) {
    if (!str_contains($cleanup, "'" . $table . "'") || str_contains($schema, '`' . $table . '`')) {
        throw new RuntimeException('Unused session table was not removed: ' . $table);
    }
}
if (!str_contains($loginCleanup, "dropTable('failed_logins', true)") || str_contains($schema, '`failed_logins`')) {
    throw new RuntimeException('The raw-IP legacy login-attempt table was not removed.');
}
if (!str_contains($loginCleanup, 'must not be recreated')) {
    throw new RuntimeException('The legacy login-attempt table migration must be irreversible.');
}
if (
    is_file(__DIR__ . '/../app/Database/Migrations/2026-08-09-000002_CreateFusionGenSessions.php')
    || str_contains($session, 'fg_sessions')
) {
    throw new RuntimeException('Database-backed session storage must not be recreated.');
}
foreach (['development', 'production', 'testing'] as $environment) {
    $boot = (string) file_get_contents(__DIR__ . '/../app/Config/Boot/' . $environment . '.php');
    if (
        !str_contains($boot, "ini_set('session.gc_probability', '1')")
        || !str_contains($boot, "ini_set('session.gc_divisor', '100')")
    ) {
        throw new RuntimeException('Request-based session garbage collection is not guaranteed in ' . $environment . '.');
    }
}

echo "Auth foundation contract passed.\n";
