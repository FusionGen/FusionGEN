<?php

declare(strict_types=1);

require __DIR__ . '/Support/render_bootstrap.php';

use FusionGen\Rendering\SmartyRenderer;

require dirname(__DIR__) . '/vendor/autoload.php';
require dirname(__DIR__) . '/modules/ucp/Controllers/UcpMenuAdminController.php';

$root = dirname(__DIR__);
$module = $root . '/modules/ucp';
$migration = (string) file_get_contents(
    $root . '/app/Database/Migrations/2026-09-05-000004_CreateUcpNavigation.php',
);
$repairMigration = (string) file_get_contents(
    $root . '/app/Database/Migrations/2026-09-08-000001_RepairUcpNavigation.php',
);
$repository = (string) file_get_contents(
    $module . '/Infrastructure/UcpNavigationRepository.php',
);
$controller = (string) file_get_contents(
    $module . '/Controllers/UcpMenuAdminController.php',
);
$renderer = (string) file_get_contents($module . '/Services/UcpPageRenderer.php');
$routes = (string) file_get_contents($module . '/Config/Routes.php');
$services = (string) file_get_contents($module . '/Config/Services.php');
$navigation = (string) file_get_contents($module . '/Views/navigation.tpl');
$adminView = (string) file_get_contents($module . '/Views/ucp_menu_admin.tpl');
$schema = (string) file_get_contents($root . '/install/SQL/database.sql');
$manifest = json_decode(
    (string) file_get_contents($module . '/manifest.json'),
    true,
    32,
    JSON_THROW_ON_ERROR,
);
$release = json_decode(
    (string) file_get_contents($root . '/fusiongen.json'),
    true,
    32,
    JSON_THROW_ON_ERROR,
);

foreach (['menu_ucp', 'permissionModule', 'enabled'] as $expected) {
    if (!str_contains($migration, $expected) || !str_contains($schema, $expected)) {
        throw new RuntimeException('UCP navigation schema is incomplete: ' . $expected);
    }
}
foreach (['insertBatch', "'de' =>"] as $expected) {
    if (!str_contains($migration, $expected)) {
        throw new RuntimeException('UCP navigation migration defaults are incomplete: ' . $expected);
    }
}
foreach (['ensureColumns', 'ensureVisibilityIndex', "'messages'", "'unstuck'", "'levelup'"] as $expected) {
    if (!str_contains($repairMigration, $expected)) {
        throw new RuntimeException('UCP navigation repair migration is incomplete: ' . $expected);
    }
}
if (!str_contains($schema, '"de"')) {
    throw new RuntimeException('Fresh UCP navigation defaults are not multilingual.');
}
if (strcmp($release['databaseMigration'] ?? '', '2026-09-09-000001') < 0) {
    throw new RuntimeException('The release migration level does not include UCP navigation.');
}
foreach (['select(\'*\')', "orderBy('group'", 'transException(true)', 'normalizeOrder'] as $expected) {
    if (!str_contains($repository, $expected)) {
        throw new RuntimeException('UCP navigation persistence is incomplete: ' . $expected);
    }
}
foreach ([
    'validateData(',
    'NavigationIconCatalog::validationRule()',
    'permissionOptions()',
    '->enabled()',
    'JsonTranslations::encode',
    'FILTER_VALIDATE_URL',
    "!isset(\$parts['user'])",
] as $expected) {
    if (!str_contains($controller, $expected)) {
        throw new RuntimeException('UCP navigation administration is insecure or incomplete: ' . $expected);
    }
}
foreach ([
    'UcpNavigationRepository',
    'JsonTranslations::value',
    'NavigationIconCatalog::cssClass',
    'new Permission($module, $permission)',
    'FILTER_VALIDATE_URL',
    'bestActive',
] as $expected) {
    if (!str_contains($renderer, $expected)) {
        throw new RuntimeException('Dynamic UCP navigation rendering is incomplete: ' . $expected);
    }
}
foreach ([
    "'admin/ucp-menu'",
    'UcpMenuAdminController::save',
    'UcpMenuAdminController::delete',
    'permission:ucp.manage_menu',
    'audit:admin',
] as $expected) {
    if (!str_contains($routes, $expected)) {
        throw new RuntimeException('Protected UCP navigation routes are incomplete: ' . $expected);
    }
}
if (
    !str_contains($services, 'self::navigation()')
    || ($manifest['permissions']['manage_menu']['default'] ?? null) !== false
    || isset($manifest['roles'])
    || !isset($manifest['admin'])
) {
    throw new RuntimeException('The UCP navigation service or deny-by-default ACL is incomplete.');
}
foreach ([
    'data-icon-picker',
    'data-language-tabs',
    'name="permission"',
    'name="enabled"',
    'name="confirm" value="delete"',
] as $expected) {
    if (!str_contains($adminView, $expected)) {
        throw new RuntimeException('The UCP navigation ACP interface is incomplete: ' . $expected);
    }
}
foreach (['iconClass', 'groupStart', 'description'] as $expected) {
    if (!str_contains($navigation, $expected)) {
        throw new RuntimeException('The public UCP navigation template is incomplete: ' . $expected);
    }
}
foreach (['navigationAvatarUrl', 'navigationAvatarPageUrl', 'navigationAvatarAlt'] as $expected) {
    if (!str_contains($navigation, $expected) || !str_contains($renderer, $expected)) {
        throw new RuntimeException('The shared UCP avatar is incomplete: ' . $expected);
    }
}
if (is_file($module . '/Config/Links.php') || is_file($module . '/Config/Links.php.dist')) {
    throw new RuntimeException('The obsolete hardcoded UCP link configuration still exists.');
}

$controllerInstance = new Modules\Ucp\Controllers\UcpMenuAdminController();
$linkValidator = new ReflectionMethod($controllerInstance, 'validLink');
foreach (['ucp', 'ucp/settings?tab=profile', 'https://example.test/path?q=1'] as $link) {
    if ($linkValidator->invoke($controllerInstance, $link) !== true) {
        throw new RuntimeException('A safe UCP navigation link was rejected: ' . $link);
    }
}
foreach ([
    '../admin',
    '//example.test/path',
    'http://example.test/path',
    'https://user@example.test/path',
    'javascript:alert(1)',
] as $link) {
    if ($linkValidator->invoke($controllerInstance, $link) !== false) {
        throw new RuntimeException('An unsafe UCP navigation link was accepted: ' . $link);
    }
}

$requiredKeys = [
    'permissionManageMenu',
    'ucpMenuTitle',
    'ucpMenuDescription',
    'ucpMenuPermission',
    'ucpMenuInvalidPermission',
    'ucpMenuInvalidLink',
];
foreach (['en', 'fr', 'es', 'ro', 'de'] as $locale) {
    $language = require $module . '/Language/' . $locale . '/Ucp.php';
    foreach ($requiredKeys as $key) {
        if (!is_string($language[$key] ?? null) || trim($language[$key]) === '') {
            throw new RuntimeException('UCP navigation translation is missing: ' . $locale . '.' . $key);
        }
    }
}

$compile = sys_get_temp_dir()
    . DIRECTORY_SEPARATOR
    . 'fusiongen-ucp-menu-smarty-'
    . bin2hex(random_bytes(8));
try {
    $smarty = new SmartyRenderer($compile);
    $row = [
        'id' => 1,
        'name' => '{"en":"Account"}',
        'name_en' => 'Account',
        'description_en' => '',
        'description_fr' => '',
        'description_es' => '',
        'description_ro' => '',
        'description_de' => '',
        'name_fr' => '',
        'name_es' => '',
        'name_ro' => '',
        'name_de' => '',
        'link' => 'ucp',
        'icon' => 'user',
        'group' => 1,
        'permissionId' => 'ucp.view',
        'enabled' => 1,
        'editUrl' => '/admin/ucp-menu?edit=1',
        'deleteUrl' => '/admin/ucp-menu/1/delete',
        'moveUrl' => '/admin/ucp-menu/1/move',
    ];
    $smarty->render($module . '/Views', 'ucp_menu_admin.tpl', [
        'rows' => [$row],
        'hasRows' => true,
        'formRow' => $row,
        'isEditing' => true,
        'locales' => ['en', 'fr', 'es', 'ro', 'de'],
        'menuIcons' => ['user'],
        'permissionOptions' => ['ucp.view' => 'ucp.view'],
        'errors' => [],
        'hasErrors' => false,
        'message' => '',
        'hasMessage' => false,
        'saveUrl' => '/admin/ucp-menu',
        'cancelUrl' => '/admin/ucp-menu',
        'csrfName' => 'csrf_test',
        'csrfHash' => 'hash',
        'text' => require $module . '/Language/en/Ucp.php',
    ]);
} finally {
    if (is_dir($compile)) {
        foreach (glob($compile . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        rmdir($compile);
    }
}

echo 'UCP navigation contract passed.' . PHP_EOL;
