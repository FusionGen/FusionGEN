<?php

declare(strict_types=1);

$manifest = json_decode((string) file_get_contents(__DIR__ . '/../modules/page/manifest.json'), true, 512, JSON_THROW_ON_ERROR);
$routes = (string) file_get_contents(__DIR__ . '/../modules/page/Config/Routes.php');
$controller = (string) file_get_contents(__DIR__ . '/../modules/page/Controllers/PageController.php');
$repository = (string) file_get_contents(__DIR__ . '/../modules/page/Infrastructure/PageRepository.php');
$template = (string) file_get_contents(__DIR__ . '/../modules/page/Views/show.tpl');
$admin = (string) file_get_contents(__DIR__ . '/../modules/page/Controllers/PageAdminController.php');
$access = (string) file_get_contents(__DIR__ . '/../modules/page/Infrastructure/PageAccessRepository.php');
$adminTemplate = (string) file_get_contents(__DIR__ . '/../modules/page/Views/admin_form.tpl');
$migration = (string) file_get_contents(__DIR__ . '/../app/Database/Migrations/2026-09-03-000001_RemoveRedundantRuntimeTables.php');
$aclAdmin = (string) file_get_contents(__DIR__ . '/../modules/admin/Infrastructure/AdminAclRepository.php');
$translationMigration = (string) file_get_contents(__DIR__ . '/../app/Database/Migrations/2026-08-11-000004_NormalizePageTranslations.php');
$themeTemplate = (string) file_get_contents(__DIR__ . '/../themes/default/modules/page/show.tpl');
$themeLayout = (string) file_get_contents(__DIR__ . '/../themes/default/Views/layout.tpl');

if (array_key_exists('namespace', $manifest) || ($manifest['permissions']['view']['default'] ?? null) !== true || ($manifest['permissions']['view_restricted']['default'] ?? null) !== false) {
    throw new RuntimeException('Page module manifest must declare native public and restricted-page permissions.');
}
foreach (["get('page/(:segment)'", 'permission:page.view'] as $expected) {
    if (!str_contains($routes, $expected)) {
        throw new RuntimeException('Native Page route is missing: ' . $expected);
    }
}
foreach (["get('page/admin'", "post('page/admin'", "post('page/admin/(:num)/delete'", 'permission:page.manage', 'permission:page.create', 'permission:page.edit', 'permission:page.delete'] as $expected) {
    if (!str_contains($routes, $expected)) {
        throw new RuntimeException('Native Page administration route is missing: ' . $expected);
    }
}
foreach (['PageRepository', "new Permission('page', 'view_restricted')", 'smartyRenderer', 'PageNotFoundException'] as $expected) {
    if (!str_contains($controller, $expected)) {
        throw new RuntimeException('Native public page controller is incomplete: ' . $expected);
    }
}
foreach (['->table(\'pages\')', "->select('*')", 'JsonTranslations::value(', '$permission !== \'\'', 'CACHE_KEY_PREFIX', '$this->cache->delete(', "trim((string) (\$row['permission'] ?? '')) === ''"] as $expected) {
    if (!str_contains($repository, $expected)) {
        throw new RuntimeException('Page repository must read localized legacy page data natively: ' . $expected);
    }
}
foreach (['private const LEGACY', '\'english\' => \'en\'', 'json_encode(', 'JSON_UNESCAPED_UNICODE'] as $expected) {
    if (!str_contains($translationMigration, $expected)) {
        throw new RuntimeException('Page translation migration is incomplete: ' . $expected);
    }
}
if (
    str_contains($template, '<h1')
    || !str_contains($template, '{sanitized_html item=$page.content}')
    || !str_contains($themeLayout, 'id="page-title"')
) {
    throw new RuntimeException('Page output must use the native Smarty view.');
}
foreach (['CmsHtmlSanitizer', 'sanitize($page->content)'] as $expected) {
    if (!str_contains($controller, $expected)) {
        throw new RuntimeException('Public CMS page HTML must be sanitized before rendering: ' . $expected);
    }
}
if (
    !is_file(__DIR__ . '/../modules/page/Assets/css/page.css')
    || !str_contains($themeTemplate, '{sanitized_html item=$page.content}')
    || !str_contains($themeLayout, 'section-pageheader')
    || !str_contains($themeLayout, 'pagebody page page-{$moduleSlug}')
) {
    throw new RuntimeException('Page module and default-theme styling contract is incomplete.');
}
foreach (['create()', 'update(int $id)', 'delete(int $id)', 'validateData(', "'confirm' => 'required|in_list[delete]'", 'PageAccessRepository', 'pageRenderer'] as $expected) {
    if (!str_contains($admin, $expected)) {
        throw new RuntimeException('Native Page administration must use CI4 validation, access storage and Smarty: ' . $expected);
    }
}
if (str_contains($admin, '$_POST') || str_contains($admin, 'MX_Controller') || str_contains($admin, 'CI_Model')) {
    throw new RuntimeException('Native Page administration must not depend on CI3 request or controller APIs.');
}
foreach (["->table('acl_account_groups')", "'acl_group_permissions AS permissions'", 'replaceGroups', 'groupIdsFor'] as $expected) {
    if (!str_contains($access, $expected)) {
        throw new RuntimeException('Restricted page access must use the established ACL tables: ' . $expected);
    }
}
foreach (['{$csrfName}', '{$csrfHash}', 'name="title_{$translation.locale}"', 'name="access_group_ids[]"'] as $expected) {
    if (!str_contains($adminTemplate, $expected)) {
        throw new RuntimeException('Page admin Smarty form is missing CSRF, localized title or access fields: ' . $expected);
    }
}
foreach (['fg_page_account_access', 'fg_sessions', 'ci_sessions'] as $expected) {
    if (!str_contains($migration, $expected)) {
        throw new RuntimeException('ACL consolidation migration is incomplete: ' . $expected);
    }
}
if (!str_contains($access, "'module' => self::MODULE")) {
    throw new RuntimeException('Restricted page permissions must be stored in the page ACL namespace.');
}
foreach (["tableExists('pages')", '\'id\' => $id', "'Page.pageAccessPermission'"] as $expected) {
    if (!str_contains($aclAdmin, $expected)) {
        throw new RuntimeException('Dynamic page permissions must be available in ACL administration: ' . $expected);
    }
}
if (is_file(__DIR__ . '/../app/Database/Migrations/2026-08-10-000004_CreateFusionGenPageAccess.php')) {
    throw new RuntimeException('The redundant page-access table migration must not be recreated.');
}

echo 'Page module contract passed.' . PHP_EOL;
