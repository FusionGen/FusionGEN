<?php

declare(strict_types=1);

$root = __DIR__ . '/..';
$renderer = (string) file_get_contents($root . '/app/FusionGen/Sideboxes/SideboxRenderer.php');
$repository = (string) file_get_contents($root . '/app/FusionGen/Sideboxes/SideboxRepository.php');
$access = (string) file_get_contents($root . '/app/FusionGen/Sideboxes/SideboxAccessPolicy.php');
$permissionResolver = (string) file_get_contents(
    $root . '/app/FusionGen/Authorization/PlacementPermissionResolver.php',
);
$migration = (string) file_get_contents($root . '/app/Database/Migrations/2026-09-09-000001_ReplaceRolesWithGroupPermissions.php');
$provider = (string) file_get_contents($root . '/modules/sidebox_toppvp/Sidebox.php');
$topPvpController = (string) file_get_contents($root . '/modules/sidebox_toppvp/Controllers/TopPvpController.php');
$manifest = json_decode((string) file_get_contents($root . '/modules/sidebox_toppvp/manifest.json'), true, 512, JSON_THROW_ON_ERROR);
$configurationFields = require $root . '/modules/sidebox_toppvp/Config/Configuration.php';
$configuration = require $root . '/modules/sidebox_toppvp/Config/TopPvp.php';
$honorableKills = (string) file_get_contents($root . '/app/FusionGen/Realms/HonorableKillReader.php');
$polls = (string) file_get_contents($root . '/modules/sidebox_poll/Infrastructure/PollRepository.php');
$pollServices = (string) file_get_contents($root . '/modules/sidebox_poll/Config/Services.php');
$pollAdmin = (string) file_get_contents($root . '/modules/sidebox_poll/Controllers/PollAdminController.php');

foreach (['sideboxes', 'orderBy(\'order\'', 'displayName', 'sidebox_'] as $expected) {
    if (!str_contains($repository . $renderer, $expected)) {
        throw new RuntimeException('Native sidebox placement convention is incomplete: ' . $expected);
    }
}
foreach (['acl_account_groups', 'acl_group_permissions', "resolve('sidebox'"] as $expected) {
    if (!str_contains($access . $permissionResolver, $expected)) {
        throw new RuntimeException('Sidebox visibility must use the established ACL tables: ' . $expected);
    }
}
foreach (['canViewMany', "whereIn('permission_name'"] as $expected) {
    if (!str_contains($access . $renderer . $permissionResolver, $expected)) {
        throw new RuntimeException('Sidebox ACL checks are not batched: ' . $expected);
    }
}
foreach (['canViewPlacement', '$sidebox->id === $id', '$sidebox->type === $type'] as $expected) {
    if (!str_contains($renderer, $expected)) {
        throw new RuntimeException('AJAX sidebox placement authorization is incomplete: ' . $expected);
    }
}
foreach (['acl_roles', 'acl_roles_permissions', 'acl_group_roles', 'acl_account_roles', 'acl_account_permissions'] as $expected) {
    if (!str_contains($migration, $expected)) {
        throw new RuntimeException('Legacy sidebox role cleanup migration is incomplete: ' . $expected);
    }
}
if (isset($manifest['configuration']) || ($configurationFields['pvp_players']['file'] ?? null) !== 'Config/TopPvp.php' || $configuration !== ['pvp_players' => 5, 'pvp_realms' => [1]]) {
    throw new RuntimeException('Top PvP sidebox must retain its operator-owned PHP configuration and multi-realm defaults.');
}
foreach (['SideboxProvider', "module_service('sidebox_toppvp', 'configuration')", 'smartyRenderer'] as $expected) {
    if (!str_contains($provider, $expected)) {
        throw new RuntimeException('Top PvP sidebox must use the native sidebox and realm services: ' . $expected);
    }
}
foreach (['honorableKillReader', 'TopPvpConfiguration', 'setJSON('] as $expected) {
    if (!str_contains($topPvpController, $expected)) {
        throw new RuntimeException('Top PvP AJAX realm loading is incomplete: ' . $expected);
    }
}
foreach (['MX_Controller', 'CI_Model', 'get_instance()', 'application/modules'] as $forbidden) {
    if (str_contains($provider, $forbidden) || str_contains($renderer, $forbidden)) {
        throw new RuntimeException('Native sideboxes must not retain CI3 runtime dependencies.');
    }
}
foreach (['en', 'fr', 'es', 'ro', 'de'] as $locale) {
    $language = (string) file_get_contents($root . '/modules/sidebox_toppvp/Language/' . $locale . '/SideboxToppvp.php');
    if (!str_contains($language, '$lang[') || !str_contains($language, 'return $lang;')) {
        throw new RuntimeException('Top PvP sidebox needs $lang-style translations for ' . $locale . '.');
    }
}
foreach (['pvp_honorable_kills', 'instanceof BaseResult', 'connection->error()', 'throw new RuntimeException'] as $expected) {
    if (!str_contains($honorableKills, $expected)) {
        throw new RuntimeException('Top PvP must use and safely handle the selected emulator query: ' . $expected);
    }
}
foreach (['CACHE_TTL', 'cache->get(', 'cache->save('] as $expected) {
    if (!str_contains($honorableKills, $expected)) {
        throw new RuntimeException('Top PvP reads must remain briefly cached: ' . $expected);
    }
}
foreach (['ACTIVE_CACHE_TTL', 'ADMIN_LIMIT', 'answersFor(', 'whereIn(\'answers.questionid\''] as $expected) {
    if (!str_contains($polls, $expected)) {
        throw new RuntimeException('Poll reads must remain bounded and batched: ' . $expected);
    }
}
if (!str_contains($pollServices, "service('fusionDataCache')") || !str_contains($pollAdmin, 'in_list[delete]')) {
    throw new RuntimeException('Poll caching or destructive-action validation is incomplete.');
}

echo "Sidebox contract passed.\n";
