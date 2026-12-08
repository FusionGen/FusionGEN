<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$module = $root . '/modules/admin';
$manifest = json_decode((string) file_get_contents($module . '/manifest.json'), true, 512, JSON_THROW_ON_ERROR);
$routes = (string) file_get_contents($module . '/Config/Routes.php');
$controllers = '';
foreach (glob($module . '/Controllers/*.php') ?: [] as $file) {
    $controllers .= (string) file_get_contents($file);
}
$contentController = (string) file_get_contents(
    $module . '/Controllers/ContentAdminController.php',
);
$infrastructure = '';
foreach (glob($module . '/Infrastructure/*.php') ?: [] as $file) {
    $infrastructure .= (string) file_get_contents($file);
}
$navigationPolicy = (string) file_get_contents($root . '/app/FusionGen/Themes/ThemeNavigationAccessPolicy.php');
$placementPermissions = (string) file_get_contents(
    $root . '/app/FusionGen/Authorization/PlacementPermissionResolver.php',
);
$navigationRepository = (string) file_get_contents($root . '/app/FusionGen/Themes/ThemeNavigationRepository.php');
$menuMigration = (string) file_get_contents(
    $root . '/app/Database/Migrations/2026-08-21-000003_NormalizeMenuAclNamespace.php',
);

$permissions = [
    'view_dashboard', 'manage_theme', 'manage_modules', 'manage_module_configs',
    'manage_realms', 'manage_settings', 'manage_acl', 'manage_accounts',
    'manage_menu', 'manage_sideboxes', 'manage_slider', 'view_logs',
    'manage_email', 'manage_cache', 'view_sessions', 'manage_backups',
];
foreach ($permissions as $permission) {
    if (($manifest['permissions'][$permission]['default'] ?? null) !== false) {
        throw new RuntimeException('Admin permission must be explicit and deny-by-default: ' . $permission);
    }
}
if (
    isset($manifest['configuration'], $manifest['routeProvider'])
    || isset($manifest['roles'])
    || !isset($manifest['admin'])
) {
    throw new RuntimeException('Admin configuration must stay in Config files while permissions and navigation remain manifest metadata.');
}

foreach ([
    "get('admin'", "get('admin/acl'", "get('admin/accounts'", "get('admin/logs'",
    "get('admin/email'", "get('admin/cache'", "get('admin/sessions'", "get('admin/backups'",
    'permission:admin.manage_acl', 'permission:admin.manage_accounts',
    'permission:admin.manage_menu', 'permission:admin.manage_sideboxes',
    'permission:admin.manage_slider', 'permission:admin.manage_backups',
] as $expected) {
    if (!str_contains(preg_replace('/\s+/', '', $routes), preg_replace('/\s+/', '', $expected))) {
        throw new RuntimeException('Full native Admin route contract is missing: ' . $expected);
    }
}
if (!str_contains($routes, "'audit:admin'")) {
    throw new RuntimeException('Protected Admin mutations must write to the native CMS audit log.');
}
foreach (['validateData(', 'pageRenderer', 'CmsHtmlSanitizer', 'AdminAccountRepository', 'AdminAclRepository'] as $expected) {
    if (!str_contains($controllers, $expected)) {
        throw new RuntimeException('Full native Admin controller contract is missing: ' . $expected);
    }
}
if (
    !str_contains($contentController, "service('cmsHtmlSanitizer')")
    || str_contains($contentController, 'new CmsHtmlSanitizer()')
) {
    throw new RuntimeException('Admin content sanitization must use the shared cached sanitizer.');
}
if (preg_match('/getPost\(\'confirm\'\)\s*!==/', $controllers) === 1) {
    throw new RuntimeException('Admin confirmation forms must use CI4 validation.');
}
foreach (['transException(true)', 'protectIdentifiers', 'where(', 'limit('] as $expected) {
    if (!str_contains($infrastructure . (string) file_get_contents($module . '/Services/CmsBackupManager.php'), $expected)) {
        throw new RuntimeException('Admin persistence security contract is missing: ' . $expected);
    }
}
if (!str_contains($infrastructure, 'config(Authentication::class)->realmId')) {
    throw new RuntimeException('Account administration must use the configured authentication realm.');
}
foreach (['setPlacementPermission', "'menu'", "'sidebox'", 'acl_group_permissions'] as $expected) {
    if (!str_contains($infrastructure, $expected)) {
        throw new RuntimeException('Admin placement ACL contract is missing: ' . $expected);
    }
}
foreach (['acl_account_groups', 'acl_group_permissions', "resolve('menu'"] as $expected) {
    if (!str_contains($navigationPolicy . $placementPermissions, $expected)) {
        throw new RuntimeException('Theme navigation ACL policy is incomplete: ' . $expected);
    }
}
foreach (['canViewMany', "whereIn('permission_name'"] as $expected) {
    if (!str_contains($navigationPolicy . $navigationRepository . $placementPermissions, $expected)) {
        throw new RuntimeException('Theme navigation ACL checks are not batched: ' . $expected);
    }
}
if (str_contains($navigationRepository, 'AuthorizationService') || !str_contains($menuMigration, "'--MENU--'")) {
    throw new RuntimeException('Legacy menu ACLs must be normalized and evaluated through group permissions.');
}
foreach (['Config/Backups.php', 'Config/Configuration.php'] as $configuration) {
    if (!is_file($module . '/' . $configuration)) {
        throw new RuntimeException('Operator-owned Admin configuration is missing: ' . $configuration);
    }
}
foreach (['en', 'fr', 'es', 'ro', 'de'] as $locale) {
    $phrases = require $module . '/Language/' . $locale . '/Admin.php';
    foreach ([
        'dashboardTitle',
        'aclTitle',
        'accountsTitle',
        'menuTitle',
        'backupsTitle',
        'automaticBackups',
        'backupIntervalHours',
        'maintenanceEnabled',
        'restrictedVisibility',
        'sourcePlacement',
        'dropdownId',
        'visitorStatistics',
        'monthly',
        'daily',
        'visits',
        'edit',
        'back',
    ] as $phrase) {
        if (!is_string($phrases[$phrase] ?? null) || trim($phrases[$phrase]) === '') {
            throw new RuntimeException('Full Admin translation is missing: ' . $locale . '.' . $phrase);
        }
    }
}
if (is_dir($root . '/application/modules/admin')) {
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root . '/application/modules/admin', FilesystemIterator::SKIP_DOTS),
    );
    foreach ($iterator as $legacyFile) {
        if ($legacyFile->isFile()) {
            throw new RuntimeException('A migrated CI3 Admin file remains: ' . $legacyFile->getPathname());
        }
    }
}
foreach (['MX_Controller', 'CI_Model', 'get_instance()', 'application/modules', '$_POST', 'unserialize('] as $legacy) {
    if (str_contains($controllers . $infrastructure, $legacy)) {
        throw new RuntimeException('Native Admin implementation retains a CI3 or unsafe dependency: ' . $legacy);
    }
}

echo 'Full Admin module contract passed.' . PHP_EOL;
