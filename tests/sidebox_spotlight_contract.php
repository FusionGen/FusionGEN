<?php

declare(strict_types=1);

require __DIR__ . '/Support/render_bootstrap.php';

use FusionGen\Rendering\SmartyRenderer;
use Modules\SideboxSpotlight\Infrastructure\SpotlightImageUrl;

$root = dirname(__DIR__);
$module = $root . '/modules/sidebox_spotlight';
require_once $root . '/vendor/autoload.php';
$required = [
    'manifest.json',
    'Sidebox.php',
    'Config/Configuration.php',
    'Config/Routes.php',
    'Config/Services.php',
    'Config/Spotlight.php',
    'Controllers/SpotlightAdminController.php',
    'Controllers/SideboxSpotlightController.php',
    'Infrastructure/SpotlightImageUrl.php',
    'Infrastructure/SpotlightRepository.php',
    'Views/sidebox.tpl',
    'Views/fragment.tpl',
    'Views/admin_index.tpl',
    'Views/admin_form.tpl',
    'Assets/css/sidebox.css',
    'Assets/css/admin.css',
    'Assets/js/sidebox.js',
    'Assets/js/admin.js',
];
foreach ($required as $file) {
    if (!is_file($module . '/' . $file)) {
        throw new RuntimeException('Spotlight module file is missing: ' . $file);
    }
}

$manifest = json_decode(
    (string) file_get_contents($module . '/manifest.json'),
    true,
    512,
    JSON_THROW_ON_ERROR,
);
$permissions = ['view' => true, 'view_admin' => false, 'add' => false, 'edit' => false, 'remove' => false];
foreach ($permissions as $permission => $default) {
    if (($manifest['permissions'][$permission]['default'] ?? null) !== $default) {
        throw new RuntimeException('Spotlight permission is invalid: ' . $permission);
    }
}
if (isset($manifest['roles']) || ($manifest['admin'][0]['links'][0]['route'] ?? null) !== 'sidebox_spotlight.admin.index') {
    throw new RuntimeException('Spotlight group permissions or automatic admin navigation metadata is invalid.');
}
foreach (['enabled', 'config', 'routeProvider'] as $forbidden) {
    if (array_key_exists($forbidden, $manifest)) {
        throw new RuntimeException('Spotlight manifest leaks runtime configuration.');
    }
}

$fields = require $module . '/Config/Configuration.php';
if (array_keys($fields) !== ['rotation_seconds', 'cache_seconds', 'max_items']) {
    throw new RuntimeException('Spotlight configuration metadata is incomplete.');
}
foreach ($fields as $definition) {
    if (($definition['file'] ?? null) !== 'Config/Spotlight.php') {
        throw new RuntimeException('Spotlight settings must remain in the module config file.');
    }
}

$routes = (string) file_get_contents($module . '/Config/Routes.php');
foreach ([
    "'sidebox_spotlight/admin'",
    "'sidebox_spotlight/admin/new'",
    "'sidebox_spotlight/admin/(:num)'",
    "'sidebox_spotlight/admin/(:num)/move'",
    "'sidebox_spotlight/admin/(:num)/delete'",
    'permission:sidebox_spotlight.view_admin',
    'permission:sidebox_spotlight.add',
    'permission:sidebox_spotlight.edit',
    'permission:sidebox_spotlight.remove',
    'audit:sidebox_spotlight',
] as $expected) {
    if (!str_contains($routes, $expected)) {
        throw new RuntimeException('Spotlight protected route is missing: ' . $expected);
    }
}
if (preg_match("/->get\([^;]+(?:delete|move)/s", $routes) === 1) {
    throw new RuntimeException('Spotlight mutation routes must never use GET.');
}

$controller = (string) file_get_contents($module . '/Controllers/SpotlightAdminController.php');
foreach ([
    'final class SpotlightAdminController',
    'AdminPageRenderer',
    'validateData(',
    'JsonTranslations::encode',
    'JsonTranslations::decode',
    "private const LOCALES = ['en', 'fr', 'es', 'ro', 'de']",
    "['confirm' => 'required|in_list[delete]']",
    "['direction' => 'required|in_list[up,down]']",
    "service('csp')",
] as $expected) {
    if (!str_contains($controller, $expected)) {
        throw new RuntimeException('Spotlight administration contract is missing: ' . $expected);
    }
}
if (!str_contains($controller, "'admin_form.tpl'") || !str_contains($controller, "'admin_index.tpl'")) {
    throw new RuntimeException('Spotlight add/edit and overview must use dedicated pages.');
}

$repository = (string) file_get_contents($module . '/Infrastructure/SpotlightRepository.php');
foreach ([
    "->select('*')",
    'SELECT * FROM ',
    'FOR UPDATE',
    'transBegin()',
    'transCommit()',
    'transRollback()',
    'BaseResult',
    'CACHE_KEY',
    'JsonTranslations::value',
    'MAX_ITEMS = 100',
] as $expected) {
    if (!str_contains($repository, $expected)) {
        throw new RuntimeException('Spotlight repository contract is missing: ' . $expected);
    }
}
if (str_contains($repository, 'getResultArray() on false')) {
    throw new RuntimeException('Spotlight repository contains an unsafe result assumption.');
}

require_once $module . '/Infrastructure/SpotlightImageUrl.php';
$images = new SpotlightImageUrl('https://cms.example.test/community/');
$local = $images->normalize('/uploads/spotlight/banner.webp');
if (
    $local !== [
        'url' => 'https://cms.example.test/community/uploads/spotlight/banner.webp',
        'origin' => '',
    ]
) {
    throw new RuntimeException('Spotlight local image path was not normalized safely.');
}
$remote = $images->normalize('https://cdn.example.test/banner.jpg?version=2');
if (($remote['origin'] ?? null) !== 'https://cdn.example.test') {
    throw new RuntimeException('Spotlight HTTPS image origin was not isolated.');
}
foreach ([
    'http://cdn.example.test/banner.jpg',
    'javascript:alert(1)',
    'data:image/svg+xml,test',
    'https://127.0.0.1/banner.jpg',
    'https://localhost/banner.jpg',
    'https://user:pass@cdn.example.test/banner.jpg',
    'https://cdn.example.test:8443/banner.jpg',
    'https://cdn.example.test/banner.jpg#fragment',
    '/../private/banner.jpg',
    '/uploads/banner.svg',
] as $unsafe) {
    if ($images->normalize($unsafe) !== null) {
        throw new RuntimeException('Unsafe spotlight image URL was accepted: ' . $unsafe);
    }
}

$sidebox = (string) file_get_contents($module . '/Sidebox.php');
foreach (['localized(', 'addImageSrc(', 'max_items', 'rotation_seconds', "site_url('sidebox_spotlight/content')", "'fragment.tpl'"] as $expected) {
    if (!str_contains($sidebox, $expected)) {
        throw new RuntimeException('Spotlight public rendering contract is missing: ' . $expected);
    }
}

$publicController = (string) file_get_contents($module . '/Controllers/SideboxSpotlightController.php');
foreach (['implements AutoRouteController', 'validateData(', 'getLocale()', 'canViewPlacement(', 'no-store'] as $expected) {
    if (!str_contains($publicController, $expected)) {
        throw new RuntimeException('Spotlight module-owned endpoint is incomplete: ' . $expected);
    }
}

$shell = (string) file_get_contents($module . '/Views/sidebox.tpl');
$template = (string) file_get_contents($module . '/Views/fragment.tpl');
foreach (['data-sidebox-spotlight-loader', 'data-content-url'] as $expected) {
    if (!str_contains($shell, $expected)) {
        throw new RuntimeException('Spotlight loading shell is incomplete: ' . $expected);
    }
}
foreach (['data-spotlight', 'data-spotlight-item', 'data-spotlight-target', 'loading="lazy"'] as $expected) {
    if (!str_contains($template, $expected)) {
        throw new RuntimeException('Spotlight Smarty behavior is missing: ' . $expected);
    }
}
foreach (['<script', 'style=', 'onclick=', 'href="javascript:', 'nofilter'] as $forbidden) {
    if (stripos($template, $forbidden) !== false) {
        throw new RuntimeException('Spotlight Smarty contains unsafe inline behavior: ' . $forbidden);
    }
}

$compile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fusiongen-spotlight-' . bin2hex(random_bytes(8));
try {
    $rendered = (new SmartyRenderer($compile))->render(
        $module . '/Views',
        'fragment.tpl',
        [
            'spotlightId' => 'spotlight-1',
            'items' => [[
                'id' => 1,
                'image' => 'https://cdn.example.test/banner.jpg',
                'title' => '<Title>',
                'contents' => '<Contents>',
                'active' => true,
                'buttonLabel' => 'Show spotlight 1',
            ]],
            'hasItems' => true,
            'hasPagination' => false,
            'rotationSeconds' => 8,
            'text' => ['empty' => 'Empty', 'pagination' => 'Navigation'],
        ],
        false,
    );
    if (!str_contains($rendered, '&lt;Title&gt;') || !str_contains($rendered, '&lt;Contents&gt;')) {
        throw new RuntimeException('Spotlight Smarty output is not escaped safely.');
    }
} finally {
    if (is_dir($compile)) {
        foreach (new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($compile, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        ) as $entry) {
            $entry->isDir() ? rmdir($entry->getPathname()) : unlink($entry->getPathname());
        }
        rmdir($compile);
    }
}

$adminView = (string) file_get_contents($module . '/Views/admin_index.tpl');
$adminForm = (string) file_get_contents($module . '/Views/admin_form.tpl');
foreach (['<table', 'data-confirm-title', 'data-spotlight-move'] as $expected) {
    if (!str_contains($adminView, $expected)) {
        throw new RuntimeException('Spotlight admin table is incomplete: ' . $expected);
    }
}
foreach (['nav nav-tabs', 'title_{$locale}', 'contents_{$locale}', 'maxlength="255"'] as $expected) {
    if (!str_contains($adminForm, $expected)) {
        throw new RuntimeException('Spotlight multilingual form is incomplete: ' . $expected);
    }
}

$publicScript = (string) file_get_contents($module . '/Assets/js/sidebox.js');
$adminScript = (string) file_get_contents($module . '/Assets/js/admin.js');
foreach (['innerHTML', 'insertAdjacentHTML', 'eval('] as $sink) {
    if (str_contains($publicScript, $sink) || str_contains($adminScript, $sink)) {
        throw new RuntimeException('Spotlight JavaScript DOM safety contract failed: ' . $sink);
    }
}
foreach (['fetch(', 'DOMParser', 'replaceChildren', 'data-sidebox-spotlight-loader'] as $expected) {
    if (!str_contains($publicScript, $expected)) {
        throw new RuntimeException('Spotlight public loader is incomplete: ' . $expected);
    }
}
foreach (['FusionGenAdmin', "method: 'POST'", "credentials: 'same-origin'", 'FormData'] as $expected) {
    if (!str_contains($adminScript, $expected)) {
        throw new RuntimeException('Spotlight secure admin JavaScript is missing: ' . $expected);
    }
}

$migration = $root . '/app/Database/Migrations/2026-09-07-000006_CreateSpotlights.php';
if (!is_file($migration)) {
    throw new RuntimeException('Spotlight database migration is missing.');
}
$migrationSource = (string) file_get_contents($migration);
$installerSql = (string) file_get_contents($root . '/install/SQL/database.sql');
foreach ([
    'sideboxes_spotlight',
    "'title' => ['type' => 'TEXT'",
    "'contents' => ['type' => 'TEXT'",
    'fg_spotlight_order',
    'JsonTranslations::normalize',
    "->select('*')",
] as $expected) {
    if (!str_contains($migrationSource, $expected)) {
        throw new RuntimeException('Spotlight migration is incomplete: ' . $expected);
    }
}
foreach ([
    'CREATE TABLE `sideboxes_spotlight`',
    '`title` text',
    '`contents` text',
    'fg_spotlight_order',
] as $expected) {
    if (!str_contains($installerSql, $expected)) {
        throw new RuntimeException('Spotlight installer SQL is incomplete: ' . $expected);
    }
}
$release = json_decode((string) file_get_contents($root . '/fusiongen.json'), true, 512, JSON_THROW_ON_ERROR);
if (strcmp($release['databaseMigration'] ?? '', '2026-09-09-000001') < 0) {
    throw new RuntimeException('FusionGEN database migration marker is stale.');
}

$keys = null;
foreach (['en', 'fr', 'es', 'ro', 'de'] as $locale) {
    $language = require $module . '/Language/' . $locale . '/SideboxSpotlight.php';
    if (!is_array($language) || in_array('', $language, true)) {
        throw new RuntimeException('Spotlight language is incomplete: ' . $locale);
    }
    $localeKeys = array_keys($language);
    if ($keys !== null && $keys !== $localeKeys) {
        throw new RuntimeException('Spotlight language keys differ for locale: ' . $locale);
    }
    $keys = $localeKeys;
}

$legacy = ['MX_Controller', 'CI_Model', '$this->load->', 'application/modules'];
foreach ($required as $file) {
    $contents = (string) file_get_contents($module . '/' . $file);
    foreach ($legacy as $forbidden) {
        if (str_contains($contents, $forbidden)) {
            throw new RuntimeException('Spotlight module contains legacy code: ' . $forbidden);
        }
    }
    if (preg_match('/(?<![A-Za-z0-9_])array\s*\(/', $contents) === 1) {
        throw new RuntimeException('Spotlight module contains legacy array syntax.');
    }
}

echo "Spotlight sidebox contract passed.\n";
