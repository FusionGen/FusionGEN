<?php

declare(strict_types=1);

$manifest = json_decode((string) file_get_contents(__DIR__ . '/../modules/news/manifest.json'), true, 512, JSON_THROW_ON_ERROR);
$routes = (string) file_get_contents(__DIR__ . '/../modules/news/Config/Routes.php');
$controller = (string) file_get_contents(__DIR__ . '/../modules/news/Controllers/NewsAdminController.php');
$repository = (string) file_get_contents(__DIR__ . '/../modules/news/Infrastructure/NewsArticleRepository.php');
$form = (string) file_get_contents(__DIR__ . '/../modules/news/Views/admin_form.tpl');
$storage = (string) file_get_contents(__DIR__ . '/../modules/news/Infrastructure/NewsImageStorage.php');
$language = (string) file_get_contents(__DIR__ . '/../modules/news/Language/en/News.php');

foreach (['manage', 'create', 'edit', 'delete'] as $permission) {
    if (($manifest['permissions'][$permission]['default'] ?? null) !== false) {
        throw new RuntimeException('News administration permission must be explicit and deny-by-default: ' . $permission);
    }
}
foreach (["get('news/admin'", "post('news/admin'", "post('news/admin/(:num)/delete'", 'permission:news.manage', 'permission:news.create', 'permission:news.edit', 'permission:news.delete'] as $expected) {
    if (!str_contains($routes, $expected)) {
        throw new RuntimeException('Native protected News administration route is missing: ' . $expected);
    }
}
foreach (['create()', 'update(int $id)', 'delete(int $id)', 'validateData(', "'confirm' => 'required|in_list[delete]'", 'NewsArticleRepository', 'pageRenderer'] as $expected) {
    if (!str_contains($controller, $expected)) {
        throw new RuntimeException('News administration must use CI4 validation, repository and Smarty: ' . $expected);
    }
}
if (str_contains($controller, '$_POST') || str_contains($controller, 'CI_Model') || str_contains($controller, 'MX_Controller')) {
    throw new RuntimeException('News administration must not use CI3 request or controller APIs.');
}
foreach (['allForAdministration()', 'createForAdministration(', 'updateForAdministration(', 'deleteForAdministration('] as $expected) {
    if (!str_contains($repository, $expected)) {
        throw new RuntimeException('Native repository is missing an administration operation: ' . $expected);
    }
}
foreach (['invalidateArticle(', 'invalidateCollection()'] as $expected) {
    if (!str_contains($repository, $expected)) {
        throw new RuntimeException('News administration cache invalidation is missing: ' . $expected);
    }
}
foreach (['{$csrfName}', '{$csrfHash}', 'name="headline_{$translation.locale}"', 'name="content_{$translation.locale}"'] as $expected) {
    if (!str_contains($form, $expected)) {
        throw new RuntimeException('News admin Smarty form is missing CSRF or translation fields: ' . $expected);
    }
}
if (!str_contains($language, "'createArticle'") || !str_contains($form, "{lang('saveArticle', 'news')}") || !str_contains($controller, "lang('News.")) {
    throw new RuntimeException('News visible text must be served from the module language files.');
}
foreach ([
    'application/modules/news/controllers/Admin.php',
    'application/modules/news/models/News_model.php',
    'application/modules/news/views/admin.tpl',
    'application/modules/news/views/admin_new.tpl',
    'application/modules/news/views/admin_edit.tpl',
    'application/modules/news/js/admin.js',
    'application/modules/news/manifest.json',
] as $legacyPath) {
    if (file_exists(__DIR__ . '/../' . $legacyPath)) {
        throw new RuntimeException('Migrated News administration legacy source must be removed: ' . $legacyPath);
    }
}
foreach (['getimagesize(', 'random_bytes(16)', 'MAX_BYTES = 10485760', 'MAX_WIDTH = 1920', 'MAX_HEIGHT = 1080', 'image/svg+xml'] as $expected) {
    if ($expected !== 'image/svg+xml' && !str_contains($storage, $expected)) {
        throw new RuntimeException('News image storage lacks required hardening: ' . $expected);
    }
    if ($expected === 'image/svg+xml' && str_contains($storage, $expected)) {
        throw new RuntimeException('SVG uploads must remain disabled because they can contain active content.');
    }
}

echo "News administration contract passed.\n";
