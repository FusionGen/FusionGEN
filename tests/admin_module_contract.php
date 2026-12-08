<?php

declare(strict_types=1);

$manifest = json_decode((string) file_get_contents(__DIR__ . '/../modules/admin/manifest.json'), true, 512, JSON_THROW_ON_ERROR);
$routes = (string) file_get_contents(__DIR__ . '/../modules/admin/Config/Routes.php');
$controller = (string) file_get_contents(__DIR__ . '/../modules/admin/Controllers/ModuleAdminController.php');
$template = (string) file_get_contents(__DIR__ . '/../modules/admin/Views/module_index.tpl');
$manager = (string) file_get_contents(__DIR__ . '/../app/FusionGen/Modules/ModuleManager.php');

if (($manifest['permissions']['manage_modules']['default'] ?? null) !== false) {
    throw new RuntimeException('Module administration permission must be explicit and deny-by-default.');
}
foreach (["get('admin/modules'", "post('admin/modules'", "post('admin/modules/upload'", 'permission:admin.manage_modules'] as $expected) {
    if (!str_contains($routes, $expected)) {
        throw new RuntimeException('Native protected module administration route is missing: ' . $expected);
    }
}
foreach (['validateData(', '$this->validate([', "'action' => 'required|in_list[enable,disable,uninstall]'", 'ModuleArchiveInstaller', 'ModuleManager', 'reconcile()', 'available(', "lang('Admin.", 'pageRenderer'] as $expected) {
    if (!str_contains($controller, $expected)) {
        throw new RuntimeException('Module administration must use CI4 validation, module manager, Smarty and language phrases: ' . $expected);
    }
}
if (str_contains($controller, '$_POST') || str_contains($controller, 'MX_Controller') || str_contains($controller, 'die(')) {
    throw new RuntimeException('Module administration must not use CI3 request or controller APIs.');
}
foreach (["{lang('moduleHeading', 'admin')}", "{lang('uploadModule', 'admin')}", "{lang('enable', 'admin')}", "{lang('disable', 'admin')}", 'enctype="multipart/form-data"', '{$csrfName}', '{$csrfHash}'] as $expected) {
    if (!str_contains($template, $expected)) {
        throw new RuntimeException('Module administration Smarty view must use translated text and CSRF: ' . $expected);
    }
}
if (!str_contains($manager, "public function available(string \$locale = 'en'): array")) {
    throw new RuntimeException('Module manager must expose discovered modules for native administration.');
}
foreach ([
    'application/modules/admin/controllers/Modules.php',
    'application/modules/admin/views/modules.tpl',
    'application/modules/admin/js/modules.js',
    'application/modules/admin/css/modules.css',
] as $legacyPath) {
    if (file_exists(__DIR__ . '/../' . $legacyPath)) {
        throw new RuntimeException('Migrated Admin module management legacy source must be removed: ' . $legacyPath);
    }
}
foreach (['en', 'fr', 'es', 'ro', 'de'] as $locale) {
    $languagePath = __DIR__ . '/../modules/admin/Language/' . $locale . '/Admin.php';
    $source = (string) file_get_contents($languagePath);
    if (!str_contains($source, '$lang[') || !str_contains($source, 'return $lang;')) {
        throw new RuntimeException('Admin language files must use the readable CI4-compatible $lang assignment style.');
    }
    $phrases = require $languagePath;
    foreach (['moduleTitle', 'enable', 'disable', 'moduleEnabled', 'uploadModule', 'moduleUploaded'] as $key) {
        if (!isset($phrases[$key])) {
            throw new RuntimeException('Admin module language phrase is missing: ' . $locale . '.' . $key);
        }
    }
}
if (!str_contains($manager, "public function available(string \$locale = 'en'): array")) {
    throw new RuntimeException('Module manager must expose discovered modules for native administration.');
}

echo "Admin module contract passed.\n";
