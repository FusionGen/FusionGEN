<?php

declare(strict_types=1);

use FusionGen\Themes\NavigationIconCatalog;

require dirname(__DIR__) . '/vendor/autoload.php';

$root = dirname(__DIR__);
$icons = NavigationIconCatalog::all();
if (count($icons) < 675 || count($icons) !== count(array_unique($icons))) {
    throw new RuntimeException('The navigation icon allowlist is incomplete or contains duplicates.');
}
foreach ($icons as $icon) {
    if (preg_match('/^[a-z0-9][a-z0-9-]*$/', $icon) !== 1) {
        throw new RuntimeException('The navigation icon allowlist contains an unsafe class fragment.');
    }
}
foreach (['home', 'newspaper-o', 'plug', 'trophy', 'users'] as $icon) {
    if (NavigationIconCatalog::normalize($icon) !== $icon) {
        throw new RuntimeException('A standard navigation icon is unavailable: ' . $icon);
    }
}
foreach (['fa-home', 'home other', '" onload="alert(1)', '../home'] as $icon) {
    if (NavigationIconCatalog::normalize($icon) !== '') {
        throw new RuntimeException('An unsafe navigation icon was accepted.');
    }
}
if (NavigationIconCatalog::cssClass('home') !== 'fa fa-home') {
    throw new RuntimeException('The navigation icon CSS class is incorrect.');
}
if (!str_starts_with(NavigationIconCatalog::validationRule(), 'permit_empty|in_list[')) {
    throw new RuntimeException('The navigation icon CI4 validation rule is unavailable.');
}

$controller = (string) file_get_contents(
    $root . '/modules/admin/Controllers/ContentAdminController.php',
);
$repository = (string) file_get_contents(
    $root . '/app/FusionGen/Themes/ThemeNavigationRepository.php',
);
$themeRenderer = (string) file_get_contents(
    $root . '/app/FusionGen/Themes/ThemePageRenderer.php',
);
$adminRenderer = (string) file_get_contents(
    $root . '/modules/admin/Services/AdminPageRenderer.php',
);
$adminRenderer .= (string) file_get_contents($root . '/modules/admin/Services/AdminPageAssetCollector.php');
$themeHead = (string) file_get_contents(
    $root . '/themes/default/Views/parts/head.tpl',
);
$template = (string) file_get_contents(
    $root . '/modules/admin/Views/content_index.tpl',
);
$javascript = (string) file_get_contents(
    $root . '/themes/admin/Assets/js/admin.js',
);
$styles = (string) file_get_contents(
    $root . '/themes/admin/Assets/css/admin.css',
);
$schema = (string) file_get_contents($root . '/install/SQL/database.sql');
$release = json_decode(
    (string) file_get_contents($root . '/fusiongen.json'),
    true,
    32,
    JSON_THROW_ON_ERROR,
);
$migration = (string) file_get_contents(
    $root . '/app/Database/Migrations/2026-09-05-000003_AddMenuIcons.php',
);

foreach ([
    "'icon' => NavigationIconCatalog::validationRule()",
    'NavigationIconCatalog::normalize',
    "'menuIcons' =>",
] as $expected) {
    if (!str_contains($controller, $expected)) {
        throw new RuntimeException('Server-side icon picker validation is missing: ' . $expected);
    }
}
foreach (['NavigationIconCatalog::normalize', "'iconClass' =>"] as $expected) {
    if (!str_contains($repository, $expected)) {
        throw new RuntimeException('Public navigation icon normalization is missing: ' . $expected);
    }
}
foreach ([$themeRenderer, $adminRenderer, $themeHead] as $assetConsumer) {
    if (!str_contains($assetConsumer, 'vendor/font-awesome/css/font-awesome.min.css')) {
        throw new RuntimeException('A theme does not load the local navigation icon stylesheet.');
    }
}
foreach ([
    'data-icon-picker',
    'data-icon-search',
    'data-icon-value',
    'aria-selected',
    '{$text.chooseIcon}',
] as $expected) {
    if (!str_contains($template, $expected)) {
        throw new RuntimeException('Accessible icon picker markup is missing: ' . $expected);
    }
}
foreach (['replaceChildren', 'createElement', 'data-icon-picker', "event.key === 'Escape'"] as $expected) {
    if (!str_contains($javascript, $expected)) {
        throw new RuntimeException('Icon picker interaction is missing: ' . $expected);
    }
}
foreach (['innerHTML', 'eval(', 'document.write('] as $unsafeSink) {
    if (str_contains($javascript, $unsafeSink)) {
        throw new RuntimeException('Icon picker JavaScript contains an unsafe sink: ' . $unsafeSink);
    }
}
foreach (['.admin-icon-picker-grid', '.admin-icon-picker-option[aria-selected='] as $selector) {
    if (!str_contains($styles, $selector)) {
        throw new RuntimeException('Icon picker styling is missing: ' . $selector);
    }
}
if (
    !str_contains($schema, '`icon` varchar(64)')
    || !str_contains($migration, "addColumn('menu'")
    || !str_contains($migration, "fieldExists('icon', 'menu')")
    || strcmp($release['databaseMigration'] ?? '', '2026-09-09-000001') < 0
) {
    throw new RuntimeException('Fresh and upgraded installations do not own the menu icon column.');
}

$assetPaths = [
    'themes/admin/Assets/vendor/font-awesome',
    'themes/default/Assets/vendor/font-awesome',
];
foreach ($assetPaths as $assetPath) {
    $font = $root . '/' . $assetPath . '/fonts/fontawesome-webfont.woff2';
    $css = $root . '/' . $assetPath . '/css/font-awesome.min.css';
    $license = $root . '/' . $assetPath . '/LICENSE.md';
    if (!is_file($font) || !is_file($css) || !is_file($license)) {
        throw new RuntimeException('A local Font Awesome asset is missing: ' . $assetPath);
    }
    if ((string) file_get_contents($font, false, null, 0, 4) !== 'wOF2') {
        throw new RuntimeException('The local Font Awesome WOFF2 file is invalid.');
    }
    $fontStyles = (string) file_get_contents($css);
    foreach ($icons as $icon) {
        if (!str_contains($fontStyles, '.fa-' . $icon . ':before')) {
            throw new RuntimeException('The icon allowlist and local font stylesheet differ: ' . $icon);
        }
    }
}

foreach (['en', 'fr', 'es', 'ro', 'de'] as $locale) {
    $language = require $root . '/modules/admin/Language/' . $locale . '/Admin.php';
    foreach (['icon', 'chooseIcon', 'searchIcons', 'noIcon', 'closeIconPicker'] as $key) {
        if (!is_string($language[$key] ?? null) || trim($language[$key]) === '') {
            throw new RuntimeException('Icon picker translation is missing: ' . $locale . '.' . $key);
        }
    }
}

echo 'Navigation icon picker contract passed.' . PHP_EOL;
