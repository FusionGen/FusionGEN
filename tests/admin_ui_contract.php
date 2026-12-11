<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$read = static fn (string $path): string => (string) file_get_contents(
    $root . '/' . $path,
);

$renderer = $read('modules/admin/Services/AdminPageRenderer.php');
$renderer .= $read('modules/admin/Services/AdminPageAssetCollector.php');
$layout = $read('themes/admin/Views/layout.tpl');
$javascript = $read('themes/admin/Assets/js/admin.js');
$stylesheet = $read('themes/admin/Assets/css/admin.css');
$routes = $read('modules/admin/Config/Routes.php');
$accounts = $read('modules/admin/Controllers/AccountAdminController.php');
$content = $read('modules/admin/Views/content_index.tpl');
$acl = $read('modules/admin/Views/acl_index.tpl');
$groupForm = $read('modules/admin/Views/acl_group_form.tpl');
$aclController = $read('modules/admin/Controllers/AclAdminController.php');
$settings = $read('modules/admin/Views/settings_index.tpl');
$operations = $read('modules/admin/Views/operations_index.tpl');
$backups = $read('modules/admin/Services/CmsBackupManager.php');
$events = $read('modules/admin/Config/Events.php');

foreach ([
    'vendor/SweetAlert2/sweetalert2.min.css',
    'vendor/SweetAlert2/sweetalert2.min.js',
] as $asset) {
    if (!str_contains($renderer, $asset)) {
        throw new RuntimeException('SweetAlert2 is not part of the admin asset pipeline: ' . $asset);
    }
}
foreach ([
    'data-action-confirm-title',
    'window.Swal.fire',
    'input[name="confirm"]',
] as $expected) {
    if (!str_contains($layout . $javascript, $expected)) {
        throw new RuntimeException('Shared SweetAlert deletion confirmation is incomplete: ' . $expected);
    }
}
foreach ([
    'clear',
    'close',
    'complete',
    'delete',
    'install',
    'purge',
    'refund',
    'reset',
    'restore',
    'unban',
] as $action) {
    if (!str_contains($javascript, "'" . $action . "',")) {
        throw new RuntimeException('An ACP mutation is missing SweetAlert confirmation: ' . $action);
    }
}
foreach ([".fg-admin input[type='checkbox']", "input[type='checkbox']:checked"] as $selector) {
    if (!str_contains($stylesheet, $selector)) {
        throw new RuntimeException('ACP checkbox styling is incomplete: ' . $selector);
    }
}
foreach (glob($root . '/modules/*/Views/*.tpl') ?: [] as $template) {
    $source = (string) file_get_contents($template);
    if (preg_match('/type="checkbox"[^>]*name="confirm"/', $source) === 1) {
        throw new RuntimeException('An ACP action still requires a confirmation checkbox: ' . $template);
    }
}
$adminModuleScripts = [
    'modules/changelog/Assets/js/admin.js',
    'modules/gm/Assets/js/admin.js',
    'modules/sidebox_poll/Assets/js/admin.js',
    'modules/sidebox_spotlight/Assets/js/admin.js',
    'modules/teleport/Assets/js/admin.js',
];
foreach ($adminModuleScripts as $script) {
    if (str_contains($read($script), 'window.confirm')) {
        throw new RuntimeException('An ACP module still uses a native confirmation dialog: ' . $script);
    }
}

foreach (["'menu' =>", "'sideboxes' =>", "'slides' =>"] as $section) {
    if (!str_contains($routes, $section)) {
        throw new RuntimeException('Content overview route is missing: ' . $section);
    }
}
foreach (['/new', '/(:num)/edit'] as $expected) {
    if (!str_contains($routes, $expected)) {
        throw new RuntimeException('Dedicated content form route is missing: ' . $expected);
    }
}
foreach (['admin-table', 'editUrl', 'deleteUrl', 'moveUrl'] as $expected) {
    if (!str_contains($content, $expected)) {
        throw new RuntimeException('Content table overview is incomplete: ' . $expected);
    }
}
foreach (['data-icon-picker', 'data-icon-search', 'data-icon-value'] as $expected) {
    if (!str_contains($content, $expected)) {
        throw new RuntimeException('Menu icon picker is incomplete: ' . $expected);
    }
}

foreach (['admin/accounts/table', 'function table()', 'account_table.tpl'] as $expected) {
    if (!str_contains($routes . $accounts, $expected)) {
        throw new RuntimeException('AJAX account table is incomplete: ' . $expected);
    }
}
foreach (['data-admin-account-table', 'window.fetch', 'DOMParser'] as $expected) {
    if (!str_contains($read('modules/admin/Views/account_index.tpl') . $javascript, $expected)) {
        throw new RuntimeException('AJAX account table client is incomplete: ' . $expected);
    }
}
if (str_contains($javascript, 'innerHTML')) {
    throw new RuntimeException('Admin JavaScript must not use unsafe HTML sinks.');
}

foreach (['groups/new', 'groups/(:num)/edit', 'groups/(:num)/permissions'] as $expected) {
    if (!str_contains($routes, $expected)) {
        throw new RuntimeException('Dedicated ACL form route is missing: ' . $expected);
    }
}
foreach ([$acl, $groupForm] as $template) {
    if (!str_contains($template, 'admin-table') && !str_contains($template, '<fieldset')) {
        throw new RuntimeException('ACL table or module-grouped form markup is missing.');
    }
}

foreach (['nav-tabs', 'tab-content', 'settings-security', 'settings-language', 'settings-maintenance', 'settings-slider'] as $expected) {
    if (!str_contains($settings, $expected)) {
        throw new RuntimeException('Settings tabs are incomplete: ' . $expected);
    }
}

$languageTemplates = [
    $content,
    $read('modules/news/Views/admin_form.tpl'),
    $read('modules/page/Views/admin_form.tpl'),
    $read('modules/store/Views/admin_item_form.tpl'),
    $read('modules/store/Views/admin_group_form.tpl'),
    $read('modules/teleport/Views/admin_form.tpl'),
    $read('modules/sidebox_poll/Views/admin.tpl'),
];
foreach ($languageTemplates as $template) {
    foreach (['data-language-tabs', 'nav nav-tabs', 'tab-content', 'data-language-pane'] as $expected) {
        if (!str_contains($template, $expected)) {
            throw new RuntimeException('A multilingual ACP form is missing language tabs: ' . $expected);
        }
    }
}
if (!str_contains($javascript, "document.addEventListener('invalid'")) {
    throw new RuntimeException('Invalid fields in inactive language tabs cannot be revealed.');
}
preg_match_all('/\{\$text\.([A-Za-z][A-Za-z0-9_]*)\}/', $acl . $groupForm, $aclTextMatches);
foreach (array_unique($aclTextMatches[1]) as $key) {
    if (!str_contains($aclController, "'" . $key . "',")) {
        throw new RuntimeException('ACL Smarty text is not supplied by the controller: ' . $key);
    }
}
if (
    str_contains($acl . $groupForm . $routes, '$text.roles')
    || str_contains($routes, 'acl/roles')
) {
    throw new RuntimeException('Role administration must not remain in the group-only ACL interface.');
}
if (strpos($groupForm, '{$text.members}') > strpos($groupForm, '{$text.permissions}')) {
    throw new RuntimeException('Group members must be managed above group permissions.');
}
if (!str_contains($backups, "'sizeMb'") || !str_contains($operations, '{$backup.sizeMb} MB')) {
    throw new RuntimeException('Backup sizes are not rendered in MB.');
}
if (
    !str_contains($operations, 'class="card admin-visitor-chart mb-3"')
    || str_contains($operations, 'admin-card-structured admin-visitor-chart')
) {
    throw new RuntimeException('Visitor statistics must use a spaced Bootstrap card.');
}
if (!str_contains($events, "str_starts_with(") || !str_contains($events, "'admin'")) {
    throw new RuntimeException('ACP requests must not schedule background backup work.');
}

echo "Admin UI contract passed.\n";
