<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$module = $root . '/modules/gm';
$manifest = json_decode((string) file_get_contents($module . '/manifest.json'), true, 512, JSON_THROW_ON_ERROR);

foreach (['view', 'view_tickets', 'manage_tickets', 'view_bans', 'manage_bans'] as $permission) {
    if (
        !isset($manifest['permissions'][$permission])
        || !is_bool($manifest['permissions'][$permission]['default'] ?? null)
    ) {
        throw new RuntimeException('Moderation permission metadata is incomplete.');
    }
}
if (
    isset($manifest['configuration'], $manifest['enabled'])
    || isset($manifest['roles'])
    || !isset($manifest['admin'])
) {
    throw new RuntimeException('Moderation package state or configuration leaked into manifest.json.');
}

$routes = (string) file_get_contents($module . '/Config/Routes.php');
$migration = (string) file_get_contents(
    $root . '/app/Database/Migrations/2026-09-07-000004_RenameModModuleToGm.php',
);
$schema = (string) file_get_contents($root . '/install/SQL/database.sql');
$release = json_decode(
    (string) file_get_contents($root . '/fusiongen.json'),
    true,
    32,
    JSON_THROW_ON_ERROR,
);
foreach (['manage_tickets', 'manage_bans', '->post('] as $expected) {
    if (!str_contains($routes, $expected)) {
        throw new RuntimeException('Moderation mutation routes are not explicitly protected POST endpoints.');
    }
}
foreach (['permission:gm.view', 'Modules\\\\Gm\\\\Controllers', "'gm.tickets.index'"] as $expected) {
    if (!str_contains($routes, $expected)) {
        throw new RuntimeException('GM route identity is incomplete: ' . $expected);
    }
}
if (str_contains($routes, 'permission:mod.') || str_contains($routes, "->get('mod")) {
    throw new RuntimeException('The retired moderation route identity is still active.');
}
if (
    str_contains($routes, "->get('gm/bans/accounts")
    || str_contains($routes, "->get('gm/tickets/(:num)/(:num)/close")
) {
    throw new RuntimeException('A moderation mutation is exposed through GET.');
}

foreach (['AccountBanRepository.php', 'TicketRepository.php', 'GmLogRepository.php'] as $repository) {
    $source = (string) file_get_contents($module . '/Infrastructure/' . $repository);
    if (str_contains($source, 'application/modules') || str_contains($source, 'CI_Model')) {
        throw new RuntimeException('Moderation infrastructure retains a legacy dependency.');
    }
}

$settings = require $module . '/Config/Settings.php';
$configuration = require $module . '/Config/Configuration.php';
$tickets = (string) file_get_contents($module . '/Infrastructure/TicketRepository.php');
$controller = (string) file_get_contents($module . '/Controllers/TicketController.php');
if (
    ($settings['ticket_list_limit'] ?? null) !== 500
    || ($configuration['ticket_list_limit']['max'] ?? null) !== 5000
    || !str_contains($tickets, '->limit(max(10, min($limit, 5000)))')
    || !str_contains($controller, "['ticket_list_limit']")
) {
    throw new RuntimeException('Moderation ticket reads are not operator-configurable and bounded.');
}

foreach (['en', 'fr', 'es', 'ro', 'de'] as $locale) {
    $language = $module . '/Language/' . $locale . '/Gm.php';
    if (!is_file($language) || !str_contains((string) file_get_contents($language), 'return $lang;')) {
        throw new RuntimeException('Moderation language support is incomplete.');
    }
    $phrases = require $language;
    if (!is_string($phrases['configTicketListLimit'] ?? null) || $phrases['configTicketListLimit'] === '') {
        throw new RuntimeException('Moderation ticket-limit translation is incomplete.');
    }
}

if (is_dir($root . '/modules/mod') || is_file($root . '/application/modules/gm/manifest.json')) {
    throw new RuntimeException('The migrated legacy moderation module still exists.');
}

foreach ([
    "->where('module', 'mod')",
    "['module' => 'gm']",
    "packageInstallation('mod')",
    "packageInstallation('gm')",
    "where('permissionModule', 'mod')",
    "'permissionModule' => 'gm'",
    'fg_asset_registry',
] as $expected) {
    if (!str_contains($migration, $expected)) {
        throw new RuntimeException('The GM identity migration is incomplete: ' . $expected);
    }
}
foreach (["'gm', 'gavel'", "'view', 'gm'"] as $expected) {
    if (!str_contains($schema, $expected)) {
        throw new RuntimeException('The fresh-install GM navigation is incomplete: ' . $expected);
    }
}
if (strcmp($release['databaseMigration'] ?? '', '2026-09-09-000001') < 0) {
    throw new RuntimeException('The release migration level does not include the GM rename.');
}

foreach (
    new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($module, FilesystemIterator::SKIP_DOTS),
    ) as $phpFile
) {
    if (
        $phpFile instanceof SplFileInfo
        && $phpFile->getExtension() === 'php'
        && !str_contains((string) file_get_contents($phpFile->getPathname()), 'declare(strict_types=1);')
    ) {
        throw new RuntimeException('GM PHP files must use strict types.');
    }
}

$definitionFiles = glob($root . '/app/FusionGen/Emulators/Definitions/*.php') ?: [];
foreach ($definitionFiles as $definition) {
    if (!str_contains((string) file_get_contents($definition), "'send mail'")) {
        throw new RuntimeException('Every emulator must explicitly own its ingame-mail command.');
    }
}

echo "GM module contract passed.\n";
