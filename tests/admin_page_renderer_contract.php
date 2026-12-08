<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$renderer = (string) file_get_contents($root . '/modules/admin/Services/AdminPageRenderer.php');
$renderer .= (string) file_get_contents($root . '/modules/admin/Services/AdminNavigationBuilder.php')
    . (string) file_get_contents($root . '/modules/admin/Services/AdminPageAssetCollector.php')
    . (string) file_get_contents($root . '/modules/admin/Services/AdminShellContextBuilder.php');
$services = (string) file_get_contents($root . '/modules/admin/Config/Services.php');
$layout = (string) file_get_contents($root . '/themes/admin/Views/layout.tpl');
$smarty = (string) file_get_contents($root . '/app/FusionGen/Rendering/SmartyRenderer.php');
$assetResolver = (string) file_get_contents($root . '/app/FusionGen/Themes/ModulePageAssetResolver.php');

foreach ([
    'ModuleRuntimeRegistry',
    '->enabled()',
    'AuthorizationService',
    'new Permission(',
    'route_to(',
    'RenderedPage',
    'ThemeArea::Admin',
    'themeAssets(',
    "'vendor/Boxicons/css/boxicons.min.css'",
    'iconClass(',
    "optionalStyle(\$module, 'css/admin.css')",
    "optionalScript(\$module, 'js/admin.js')",
] as $expected) {
    if (!str_contains($renderer, $expected)) {
        throw new RuntimeException('Shared admin renderer contract is incomplete: ' . $expected);
    }
}
if (!str_contains($services, 'function pageRenderer(') || !str_contains($services, 'ModulePageAssetResolver')) {
    throw new RuntimeException('The admin renderer must be supplied by the module-local service convention.');
}
foreach ([
    'admin-sidebar',
    'admin-content',
    'id="sidebar-left"',
    'id="menu"',
    'class="header-right admin-account"',
    'class="userbox"',
    'class="page-header"',
    '<h2>{$title}</h2>',
    'class="bx {$section.iconClass} admin-nav-icon"',
    'page_content',
    '{$csrfName}',
    '{$csrfHash}',
    '{$logoutUrl}',
    'styleUrls',
    'scriptUrls',
] as $expected) {
    if (!str_contains($layout, $expected)) {
        throw new RuntimeException('Shared admin Smarty layout is incomplete: ' . $expected);
    }
}
foreach (['admin-sidebar-collapse', 'data-admin-nav-toggle', '$section.active', '$section.direct', '{$section.id}'] as $expected) {
    if (!str_contains($layout, $expected)) {
        throw new RuntimeException('Admin navigation interaction is incomplete: ' . $expected);
    }
}
foreach (["'active' => false", "['active'] = true", "'id' => 'admin-nav-section-'", "'id' => 'admin-nav-direct-'", "'admin.dashboard'"] as $expected) {
    if (!str_contains($renderer, $expected)) {
        throw new RuntimeException('Admin navigation state is incomplete: ' . $expected);
    }
}
if (!str_contains($smarty, 'bool $allowThemeOverride = true') || !str_contains($renderer, "'layout.tpl'")) {
    throw new RuntimeException('Admin templates must render through the dedicated admin theme.');
}
foreach (['optionalStyle', 'optionalScript', 'resolvePaths'] as $expected) {
    if (!str_contains($assetResolver, $expected)) {
        throw new RuntimeException('Convention-based admin module asset discovery is incomplete: ' . $expected);
    }
}
foreach (['css/admin.css', 'js/admin.js'] as $asset) {
    if (!is_file($root . '/themes/admin/Assets/' . $asset)) {
        throw new RuntimeException('Admin theme asset is missing: ' . $asset);
    }
}
foreach (['css/admin.css', 'js/admin.js'] as $asset) {
    if (!is_file($root . '/modules/admin/Assets/' . $asset)) {
        throw new RuntimeException('Admin module page asset is missing: ' . $asset);
    }
}
if (is_file($root . '/modules/admin/Views/layout.tpl')) {
    throw new RuntimeException('The Admin module must not contain a hardcoded theme layout.');
}

$adminModules = [
    'admin',
    'changelog',
    'donate',
    'news',
    'page',
    'sidebox_poll',
    'store',
    'teleport',
    'vote',
];
foreach ($adminModules as $module) {
    $manifest = json_decode(
        (string) file_get_contents($root . '/modules/' . $module . '/manifest.json'),
        true,
        512,
        JSON_THROW_ON_ERROR,
    );
    if (!is_array($manifest['admin'] ?? null) || $manifest['admin'] === []) {
        throw new RuntimeException('Admin navigation metadata is missing: ' . $module);
    }
    $germanFiles = glob($root . '/modules/' . $module . '/Language/de/*.php');
    if ($germanFiles === false || $germanFiles === []) {
        throw new RuntimeException('German admin language support is missing: ' . $module);
    }
}

$adminViews = array_values(array_filter(
    glob($root . '/modules/admin/Views/*.tpl') ?: [],
    static fn (string $view): bool => basename($view) !== 'access.tpl',
));
foreach (glob($root . '/modules/*/Views/admin*.tpl') ?: [] as $view) {
    $adminViews[] = $view;
}
if (count($adminViews) < 20) {
    throw new RuntimeException('Expected every native admin view in the shared shell.');
}
foreach ($adminViews as $view) {
    $source = (string) file_get_contents($view);
    if (
        preg_match('/<\/?(?:html|head|body|main)\b/i', $source) === 1
        || str_contains($source, '<script')
    ) {
        throw new RuntimeException('Admin view is not a CSP-safe shared-shell content view: ' . $view);
    }
    foreach ([
        'admin-card' => 'card',
        'admin-table' => 'table',
        'admin-field' => 'form-group',
        'admin-alert' => 'alert',
    ] as $nativeClass => $themeClass) {
        preg_match_all($nativeClass === 'admin-field' ? '/<label\\b[^>]*class="([^"]*)"/' : '/class="([^"]*)"/', $source, $classAttributes);
        foreach ($classAttributes[1] as $classAttribute) {
            $classes = preg_split('/\s+/', trim($classAttribute)) ?: [];
            if (in_array($nativeClass, $classes, true)
                && !in_array($themeClass, $classes, true)
            ) {
                throw new RuntimeException(
                    'Admin view does not apply the retained Admin theme component classes: '
                        . $view
                        . ' ('
                        . $nativeClass
                        . ')',
                );
            }
        }
    }
}

echo 'Admin page renderer contract passed.' . PHP_EOL;
