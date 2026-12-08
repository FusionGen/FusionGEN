<?php

declare(strict_types=1);

$repository = (string) file_get_contents(__DIR__ . '/../app/FusionGen/Authorization/PermissionGrantRepository.php');
if (
    !str_contains($repository, 'catch (Throwable $exception)')
    || !str_contains($repository, 'Run the pending FusionGEN database migrations:')
) {
    throw new RuntimeException('A missing group-permission schema must fail closed without a database fatal error.');
}
$owner = (string) file_get_contents(__DIR__ . '/../app/FusionGen/Installation/OwnerPermissionBootstrapper.php');
$migration = (string) file_get_contents(__DIR__ . '/../app/Database/Migrations/2026-09-09-000001_ReplaceRolesWithGroupPermissions.php');
$baseSchema = (string) file_get_contents(__DIR__ . '/../install/SQL/database.sql');

foreach (['acl_account_groups', 'acl_group_permissions'] as $table) {
    if (!str_contains($repository, $table)) {
        throw new RuntimeException('Native authorization must retain and read the existing ACL table: ' . $table);
    }
}
foreach (['private array $grants', 'loadGrants(int $accountId)', "select('module, permission_name, value')"] as $expected) {
    if (!str_contains($repository, $expected)) {
        throw new RuntimeException('ACL grants must be loaded once per account and request: ' . $expected);
    }
}
if (!str_contains($owner, "->table('acl_group_permissions')") || !str_contains($owner, "'value' => 1")) {
    throw new RuntimeException('Initial owner grants must be stored in the established ACL tables.');
}
foreach (['migrateGroupGrants', 'migrateAccountGrants', 'LEGACY_TABLES'] as $expected) {
    if (!str_contains($migration, $expected)) {
        throw new RuntimeException('Legacy assignments must be preserved before role tables are removed.');
    }
}
foreach (['PRIMARY KEY (`group_id`, `permission_name`, `module`)', '`acl_group_permissions`'] as $expected) {
    if (!str_contains($baseSchema, $expected)) {
        throw new RuntimeException('Fresh CMS installations must create usable ACL primary keys.');
    }
}
foreach (['acl_account_permissions', 'acl_account_roles', 'acl_group_roles', 'acl_roles_permissions', 'acl_roles'] as $legacy) {
    if (str_contains($baseSchema, 'CREATE TABLE `' . $legacy . '`')) {
        throw new RuntimeException('Fresh installations must not create legacy role tables: ' . $legacy);
    }
}

echo "ACL table compatibility contract passed.\n";
