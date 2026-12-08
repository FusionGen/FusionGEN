<?php

declare(strict_types=1);

$manifest = json_decode((string) file_get_contents(__DIR__ . '/../modules/changelog/manifest.json'), true, 512, JSON_THROW_ON_ERROR);
$routes = (string) file_get_contents(__DIR__ . '/../modules/changelog/Config/Routes.php');
$public = (string) file_get_contents(__DIR__ . '/../modules/changelog/Controllers/ChangelogController.php');
$admin = (string) file_get_contents(__DIR__ . '/../modules/changelog/Controllers/ChangelogAdminController.php');
$repository = (string) file_get_contents(__DIR__ . '/../modules/changelog/Infrastructure/ChangelogRepository.php');
$templates = (string) file_get_contents(__DIR__ . '/../modules/changelog/Views/index.tpl') . (string) file_get_contents(__DIR__ . '/../modules/changelog/Views/admin_index.tpl');
$configurationFields = require __DIR__ . '/../modules/changelog/Config/Configuration.php';
$configuration = require __DIR__ . '/../modules/changelog/Config/Changelog.php';

if (isset($manifest['configuration']) || ($configurationFields['limit']['file'] ?? null) !== 'Config/Changelog.php' || ($configuration['limit'] ?? null) !== 10) {
    throw new RuntimeException('Changelog must retain an operator-editable native config file.');
}
foreach (["get('changelog'", "post('changelog/categories'", "post('changelog/changes'", "post('changelog/admin/categories/(:num)/delete'", "post('changelog/admin/changes/(:num)/delete'"] as $expected) {
    if (!str_contains(preg_replace('/\s+/', '', $routes), preg_replace('/\s+/', '', $expected))) {
        throw new RuntimeException('Native changelog route is missing: ' . $expected);
    }
}
foreach (['validateData(', 'permission:changelog.', 'csrf'] as $expected) {
    if (!str_contains($routes . $public . $admin . $templates, $expected)) {
        throw new RuntimeException('Changelog mutations must use CI4 validation, permission filters and CSRF.');
    }
}
if (str_contains($public . $admin, 'MX_Controller') || str_contains($public . $admin, '$_POST') || str_contains($routes, "get('changelog/admin/categories") || str_contains($routes, "get('changelog/admin/changes")) {
    throw new RuntimeException('Changelog must not retain CI3 runtime APIs or GET mutations.');
}
foreach (["->table('changelog changes')", "->table('changelog_type')", 'transStart()', 'transComplete()'] as $expected) {
    if (!str_contains($repository, $expected)) {
        throw new RuntimeException('Changelog repository must use native CI4 persistence safely.');
    }
}
foreach (['CacheInterface', 'PUBLIC_ROWS_CACHE_KEY', 'PUBLIC_ROW_LIMIT', 'CATEGORIES_CACHE_KEY', '$this->cache->save(', '$this->cache->delete('] as $expected) {
    if (!str_contains($repository, $expected)) {
        throw new RuntimeException('Changelog structured-data cache is incomplete: ' . $expected);
    }
}
foreach (['en', 'fr', 'es', 'ro'] as $locale) {
    $language = (string) file_get_contents(__DIR__ . '/../modules/changelog/Language/' . $locale . '/Changelog.php');
    if (!str_contains($language, '$lang[') || !str_contains($language, 'return $lang;')) {
        throw new RuntimeException('Changelog must provide $lang-style translations for ' . $locale . '.');
    }
}

echo "Changelog module contract passed.\n";
