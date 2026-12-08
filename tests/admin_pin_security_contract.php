<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$filter = (string) file_get_contents($root . '/app/Filters/AdminPinFilter.php');
$filterConfig = (string) file_get_contents($root . '/app/Config/Filters.php');
$repository = (string) file_get_contents(
    $root . '/app/FusionGen/Administration/AdminPinRepository.php',
);
$hasher = (string) file_get_contents(
    $root . '/app/FusionGen/Administration/AdminPinHasher.php',
);
$session = (string) file_get_contents(
    $root . '/app/FusionGen/Administration/AdminAccessSession.php',
);
$accessController = (string) file_get_contents(
    $root . '/modules/admin/Controllers/AdminAccessController.php',
);
$accessRenderer = (string) file_get_contents(
    $root . '/modules/admin/Services/AdminAccessPageRenderer.php',
);
$accessTemplate = (string) file_get_contents(
    $root . '/modules/admin/Views/access.tpl',
);
$accessStyles = (string) file_get_contents(
    $root . '/themes/admin/Assets/css/access.css',
);
$installer = (string) file_get_contents(
    $root . '/app/Controllers/InstallerController.php',
);
$migration = (string) file_get_contents(
    $root . '/app/Database/Migrations/2026-09-04-000001_CreateAdminPinSecurity.php',
);

foreach ([
    "setStatusCode(404)",
    "adminAccessSession')->remember",
    "adminPinService')->isUnlocked",
    "'status' => 'admin_pin_required'",
    'str_ends_with($controller, \'AdminController\')',
    'AdminPageRenderer',
    'getFilters() as $filter',
    'self::ACCESS_CONTROLLER',
    "ltrim(\$controller, '\\\\') === self::ACCESS_CONTROLLER",
] as $expected) {
    if (!str_contains($filter, $expected)) {
        throw new RuntimeException('ACP routes must remain hidden behind the personal PIN filter: ' . $expected);
    }
}
if (
    !str_contains($filterConfig, "'adminarea' => AdminPinFilter::class")
    || !str_contains($filterConfig, "'adminarea',")
) {
    throw new RuntimeException('ACP controller discovery must run as a global filter.');
}
foreach (['password_hash(', 'password_verify(', 'hash_hmac(', 'PASSWORD_ARGON2ID'] as $expected) {
    if (!str_contains($hasher, $expected)) {
        throw new RuntimeException('ACP PIN hashing is incomplete: ' . $expected);
    }
}
foreach (['pin_version = pin_version + 1', 'pin_hash = NULL', 'ON DUPLICATE KEY UPDATE'] as $expected) {
    if (!str_contains($repository, $expected)) {
        throw new RuntimeException('ACP PIN invalidation is incomplete: ' . $expected);
    }
}
foreach (['idleTimeout', 'absoluteTimeout', "session->regenerate(true)"] as $expected) {
    if (!str_contains($session, $expected)) {
        throw new RuntimeException('ACP session expiry is incomplete: ' . $expected);
    }
}
foreach (['accessPageRenderer', "'access.tpl'", "'css/access.css'"] as $expected) {
    if (!str_contains($accessController . $accessRenderer, $expected)) {
        throw new RuntimeException('The ACP PIN gate does not use its standalone renderer: ' . $expected);
    }
}
foreach (['<!doctype html>', 'admin-access-page', '{if !$configured}', '{$text.viewWebsite}'] as $expected) {
    if (!str_contains($accessTemplate, $expected)) {
        throw new RuntimeException('The standalone ACP PIN template is incomplete: ' . $expected);
    }
}
foreach (['sidebar-left', 'page_content', '{$navigation', 'admin-topbar'] as $forbidden) {
    if (str_contains($accessTemplate, $forbidden)) {
        throw new RuntimeException('The ACP shell must not be visible before PIN verification: ' . $forbidden);
    }
}
if (
    str_contains($accessController, "module_service('admin', 'pageRenderer')")
    || !str_contains($accessStyles, '.admin-access-shell')
) {
    throw new RuntimeException('The ACP PIN page still depends on the unlocked administration shell.');
}
foreach (['fg_admin_pins', 'fg_admin_pin_attempts'] as $expected) {
    if (!str_contains($migration, $expected)) {
        throw new RuntimeException('ACP PIN schema is incomplete: ' . $expected);
    }
}
if (
    !str_contains($installer, "getPost('admin_pin')")
    || str_contains($installer, 'rememberInput(\'owner\', $input)')
) {
    throw new RuntimeException('The installer must store the owner PIN without recalling plaintext input.');
}

$routeFiles = glob($root . '/modules/*/Config/Routes.php') ?: [];
foreach ($routeFiles as $routeFile) {
    if (str_contains((string) file_get_contents($routeFile), 'admin-pin:')) {
        throw new RuntimeException('Module routes must not wire the global ACP PIN filter: ' . $routeFile);
    }
}

echo "ACP PIN security contract passed.\n";
