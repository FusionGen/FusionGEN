<?php

declare(strict_types=1);

$manifest = json_decode((string) file_get_contents(__DIR__ . '/../modules/admin/manifest.json'), true, 512, JSON_THROW_ON_ERROR);
$routes = (string) file_get_contents(__DIR__ . '/../modules/admin/Config/Routes.php');
$controller = (string) file_get_contents(__DIR__ . '/../modules/admin/Controllers/ThemeAdminController.php');
$template = (string) file_get_contents(__DIR__ . '/../modules/admin/Views/theme_index.tpl');
$manager = (string) file_get_contents(__DIR__ . '/../app/FusionGen/Themes/ThemeManager.php');
$adminTheme = json_decode((string) file_get_contents(__DIR__ . '/../themes/admin/manifest.json'), true, 512, JSON_THROW_ON_ERROR);
$defaultTheme = json_decode((string) file_get_contents(__DIR__ . '/../themes/default/manifest.json'), true, 512, JSON_THROW_ON_ERROR);
$adminRenderer = (string) file_get_contents(__DIR__ . '/../modules/admin/Services/AdminPageRenderer.php');
$adminRenderer .= (string) file_get_contents(__DIR__ . '/../modules/admin/Services/AdminPageAssetCollector.php');
$adminLayout = (string) file_get_contents(__DIR__ . '/../themes/admin/Views/layout.tpl');
$adminJavascript = (string) file_get_contents(__DIR__ . '/../themes/admin/Assets/js/admin.js');
$adminStyles = (string) file_get_contents(__DIR__ . '/../themes/admin/Assets/css/admin.css');

if (($manifest['permissions']['manage_theme']['default'] ?? null) !== false) {
    throw new RuntimeException('Theme administration permission must be explicit and deny-by-default.');
}
foreach (["get('admin/theme'", "post('admin/theme'", 'permission:admin.manage_theme'] as $expected) {
    if (!str_contains($routes, $expected)) {
        throw new RuntimeException('Native protected theme administration route is missing: ' . $expected);
    }
}
foreach (['validateData(', "'theme' => 'required|regex_match", 'ThemeManager', "lang('Admin.", 'pageRenderer'] as $expected) {
    if (!str_contains($controller, $expected)) {
        throw new RuntimeException('Theme administration must use CI4 validation, theme manager, Smarty and language phrases: ' . $expected);
    }
}
if (str_contains($controller, '$_POST') || str_contains($controller, 'MX_Controller') || str_contains($controller, 'die(')) {
    throw new RuntimeException('Theme administration must not use CI3 request or controller APIs.');
}
foreach (["{lang('themeHeading', 'admin')}", "{lang('themeAreaLabel', 'admin')}", "{lang('activate', 'admin')}", '{$csrfName}', '{$csrfHash}'] as $expected) {
    if (!str_contains($template, $expected)) {
        throw new RuntimeException('Theme administration Smarty view must use translated text and CSRF: ' . $expected);
    }
}
foreach (['available(string $locale', 'ThemeArea $area', "\$installedTheme['area'] === \$theme['area']", 'PackageInstallationState::Enabled'] as $expected) {
    if (!str_contains($manager, $expected)) {
        throw new RuntimeException('Theme manager must keep one active theme per area: ' . $expected);
    }
}
if (($adminTheme['area'] ?? null) !== 'admin' || ($defaultTheme['area'] ?? null) !== 'frontend') {
    throw new RuntimeException('Frontend and administration themes require separate explicit areas.');
}
foreach (['ThemeArea::Admin', "\$assets->themePath . DIRECTORY_SEPARATOR . 'Views'", "'css/theme.css'", "'css/skins/default.css'"] as $expected) {
    if (!str_contains($adminRenderer, $expected)) {
        throw new RuntimeException('The Admin renderer does not use the dedicated admin theme: ' . $expected);
    }
}
foreach ([
    'inner-wrapper',
    'id="sidebar-left"',
    'id="menu"',
    'header-right',
    'userbox',
    'profile-picture',
    'content-body',
    'page-header',
    '<h2>{$title}</h2>',
    'breadcrumbs',
    'page_content',
    '{$csrfName}',
    '{$csrfHash}',
] as $expected) {
    if (!str_contains($adminLayout, $expected)) {
        throw new RuntimeException('The migrated Admin theme layout is incomplete: ' . $expected);
    }
}
foreach (['sidebar-left-opened', 'sidebar-left-collapsed', 'data-admin-nav-toggle', 'fusiongen-admin-sidebar-scroll'] as $expected) {
    if (!str_contains($adminJavascript, $expected) && !str_contains($adminLayout, $expected)) {
        throw new RuntimeException('Admin sidebar behavior is incomplete: ' . $expected);
    }
}
foreach (['overflow-y: auto', '.admin-section[hidden]', '.admin-sidebar-collapse'] as $expected) {
    if (!str_contains($adminStyles, $expected)) {
        throw new RuntimeException('Admin sidebar styling is incomplete: ' . $expected);
    }
}
foreach ([
    'vendor/Boxicons/css/boxicons.min.css',
    'vendor/Boxicons/fonts/boxicons.woff2',
    'vendor/Boxicons/LICENSE',
    'css/theme.css',
    'css/skins/default.css',
    'css/custom.css',
    'css/admin.css',
    'css/access.css',
    'js/admin.js',
    'images/WoW_icon.svg',
] as $asset) {
    if (!is_file(__DIR__ . '/../themes/admin/Assets/' . $asset)) {
        throw new RuntimeException('Migrated Admin theme asset is missing: ' . $asset);
    }
}
if (
    !str_contains((string) file_get_contents(__DIR__ . '/../themes/admin/Assets/css/theme.css'), 'Theme Base')
    || is_dir(__DIR__ . '/../themes/admin/Assets/node_modules')
    || is_dir(__DIR__ . '/../themes/admin/Assets/css/sass')
) {
    throw new RuntimeException('The production Admin design must be retained without npm or Sass build trees.');
}
if (str_contains($adminLayout, 'https://cdnjs.cloudflare.com') || str_contains($adminLayout, '<script>')) {
    throw new RuntimeException('The Admin theme must not depend on a remote CDN or inline JavaScript.');
}
foreach (['en', 'fr', 'es', 'ro', 'de'] as $locale) {
    $phrases = require __DIR__ . '/../modules/admin/Language/' . $locale . '/Admin.php';
    foreach (['themeTitle', 'activate', 'themeActivated', 'themeAreaLabel', 'themeArea', 'copyright', 'status'] as $key) {
        if (!isset($phrases[$key])) {
            throw new RuntimeException('Admin theme language phrase is missing: ' . $locale . '.' . $key);
        }
    }
}
foreach ([
    'application/modules/admin/controllers/Theme.php',
    'application/modules/admin/views/theme.tpl',
    'application/modules/admin/js/theme.js',
    'application/modules/admin/css/theme.css',
] as $legacyPath) {
    if (file_exists(__DIR__ . '/../' . $legacyPath)) {
        throw new RuntimeException('Migrated Admin theme legacy source must be removed: ' . $legacyPath);
    }
}

foreach (['.header .admin-brand .logo {', '.header .admin-account .userbox {',
    '.header .logo-container.admin-brand {', '.header .header-right.admin-account {'] as $headerSelector) {
    if (!str_contains($adminStyles, $headerSelector)) {
        throw new RuntimeException('Admin header must override legacy logo/account positioning at mobile breakpoints: ' . $headerSelector);
    }
}

if (!preg_match('/\.header \.logo-container\s*\{[^}]*float:\s*left/s', $adminStyles)
    || !str_contains($adminStyles, 'margin: 3px 17px 0 0;')
    || !str_contains($adminStyles, 'margin: 16px 0 0 12px;')
    || !str_contains($adminStyles, '.header .admin-account .admin-profile-picture {')) {
    throw new RuntimeException('Admin header must retain Porto desktop alignment and mobile account spacing.');
}

foreach ([
    '.header .admin-menu-toggle {',
    '.header .admin-menu-toggle i {',
    'justify-content: center;',
    'transition: transform 250ms ease-out;',
    'transform: translateX(-100%);',
    'html.fixed.sidebar-left-opened .admin-sidebar {',
    'transform: translateX(0);',
    'prefers-reduced-motion: reduce',
    'top: 110px;',
    'max-width: min(16rem, calc(100vw - 90px));',
] as $expected) {
    if (!str_contains($adminStyles, $expected)) {
        throw new RuntimeException('Admin mobile navigation must center its icon and slide without Modernizr: ' . $expected);
    }
}
if (!preg_match('/\.userbox > \.admin-userbox-toggle\s*\{[^}]*display:\s*inline-block/s', $adminStyles)
    || !str_contains($adminLayout, 'class="fa custom-caret"')
    || !str_contains($adminJavascript, "navigation.querySelectorAll('a:not([data-admin-nav-toggle])')")
    || !str_contains($adminJavascript, "toggle.setAttribute('aria-label'")) {
    throw new RuntimeException('Admin account layout must preserve Porto inline alignment and accurate navigation labels.');
}

echo "Admin theme contract passed.\n";
