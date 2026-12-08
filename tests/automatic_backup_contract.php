<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$module = $root . '/modules/admin';
$scheduler = (string) file_get_contents($module . '/Services/AutomaticBackupScheduler.php');
$events = (string) file_get_contents($module . '/Config/Events.php');
$services = (string) file_get_contents($module . '/Config/Services.php');
$configuration = require $module . '/Config/Backups.php';
$metadata = require $module . '/Config/Configuration.php';

foreach ([
    'register_shutdown_function',
    'fastcgi_finish_request',
    'litespeed_finish_request',
    'session_write_close',
    'LOCK_EX | LOCK_NB',
    'latestCompletedAt',
    "service('cmsAuditLogger')",
] as $expected) {
    if (!str_contains($scheduler, $expected)) {
        throw new RuntimeException('The automatic background backup contract is incomplete: ' . $expected);
    }
}
if (!str_contains($scheduler, "CHECK_CACHE_KEY = 'admin_automatic_backup_next_check'")) {
    throw new RuntimeException('Automatic backups must use a CI4-safe cache key.');
}
foreach (['exec(', 'shell_exec(', 'proc_open(', 'getIPAddress(', 'getPost(', 'echo '] as $forbidden) {
    if (str_contains($scheduler, $forbidden)) {
        throw new RuntimeException('Automatic backups must not use a shell, visitor data or response output: ' . $forbidden);
    }
}
foreach (['post_system', "getMethod()) !== 'get'", 'isAJAX()', "'text/html'", 'getStatusCode() >= 400'] as $expected) {
    if (!str_contains($events, $expected)) {
        throw new RuntimeException('Automatic backups are not safely limited to completed HTML responses: ' . $expected);
    }
}
if (!str_contains($services, 'public static function automaticBackupScheduler')) {
    throw new RuntimeException('The Admin module does not expose its automatic backup scheduler.');
}
if (
    ($configuration['automatic'] ?? null) !== true
    || ($configuration['interval_hours'] ?? null) !== 12
    || ($metadata['automatic']['file'] ?? null) !== 'Config/Backups.php'
    || ($metadata['interval_hours']['type'] ?? null) !== 'integer'
) {
    throw new RuntimeException('Operator-owned automatic backup configuration is incomplete.');
}

echo 'Automatic background backup contract passed.' . PHP_EOL;
