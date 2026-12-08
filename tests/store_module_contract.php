<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$module = $root . '/modules/store';
$manifest = json_decode((string) file_get_contents($module . '/manifest.json'), true, 512, JSON_THROW_ON_ERROR);
$routes = (string) file_get_contents($module . '/Config/Routes.php');
$controller = (string) file_get_contents($module . '/Controllers/StoreController.php');
$itemAdmin = (string) file_get_contents($module . '/Controllers/StoreItemAdminController.php');
$orderAdmin = (string) file_get_contents($module . '/Controllers/StoreOrderAdminController.php');
$orders = (string) file_get_contents($module . '/Infrastructure/StoreOrderRepository.php');
$service = (string) file_get_contents($module . '/Services/StoreService.php');
$characters = (string) file_get_contents($module . '/Infrastructure/StoreCharacterReader.php');
$delivery = (string) file_get_contents($module . '/Services/StoreDeliveryService.php');
$queries = (string) file_get_contents($module . '/Services/StoreQueryExecutor.php');
$console = (string) file_get_contents($root . '/app/FusionGen/Realms/RealmConsoleClient.php');
$migration = (string) file_get_contents($root . '/app/Database/Migrations/2026-08-11-000006_CreateStoreOrders.php');
$groupIconMigration = (string) file_get_contents(
    $root . '/app/Database/Migrations/2026-09-06-000002_AddStoreGroupIcons.php',
);
$schema = (string) file_get_contents($root . '/install/SQL/database.sql');
$javascript = (string) file_get_contents($module . '/Assets/js/store.js');
$catalogue = (string) file_get_contents($module . '/Infrastructure/StoreCatalogRepository.php');
$adminTemplate = (string) file_get_contents($module . '/Views/admin_items.tpl');
$adminTemplate .= (string) file_get_contents($module . '/Views/admin_group_form.tpl');
$groupIconTemplate = (string) file_get_contents($module . '/Views/group_icon_picker.tpl');
$storeTemplate = (string) file_get_contents($module . '/Views/store.tpl');

if (is_dir($root . '/application/modules/store')) {
    $legacyFiles = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(
        $root . '/application/modules/store',
        FilesystemIterator::SKIP_DOTS,
    ));
    foreach ($legacyFiles as $legacyFile) {
        if ($legacyFile->isFile()) {
            throw new RuntimeException('The migrated Store module must not retain CI3 files.');
        }
    }
}

foreach (['view', 'view_orders', 'refund_orders', 'view_items', 'add_items', 'remove_items', 'edit_items', 'add_groups', 'remove_groups', 'edit_groups'] as $permission) {
    if (!isset($manifest['permissions'][$permission])) {
        throw new RuntimeException('Store manifest permission is missing: ' . $permission);
    }
}
if (isset($manifest['roles'])) {
    throw new RuntimeException('Store manifest must use group permissions without roles.');
}
if (isset($manifest['routeProvider'], $manifest['namespace'], $manifest['enabled'])) {
    throw new RuntimeException('Store manifest must use native automatic package conventions.');
}
$configuration = require $module . '/Config/Store.php';
foreach (['delivery_subject', 'delivery_body', 'minimize_groups_by_default', 'catalog_cache_seconds', 'checkout_ttl_seconds', 'max_cart_items', 'allow_console_products', 'allow_query_products'] as $key) {
    if (!array_key_exists($key, $configuration)) {
        throw new RuntimeException('Operator-owned Store configuration is missing: ' . $key);
    }
}
if ($configuration['allow_console_products'] !== false || $configuration['allow_query_products'] !== false) {
    throw new RuntimeException('High-risk Store product types must be disabled by default.');
}
foreach ([
    "post('store/checkout'",
    "post('store/pay'",
    "get('store/admin/items'",
    "post('store/admin/groups'",
    "get('store/admin/orders'",
    "post('store/admin/orders/(:num)/refund'",
    'permission:store.refund_orders',
    'permission:store.remove_groups',
    'permission:store.remove_items',
] as $expected) {
    if (!str_contains($routes, $expected)) {
        throw new RuntimeException('Required Store route or permission is missing: ' . $expected);
    }
}
foreach (['validateData(', 'smartyRenderer', 'themePageRenderer', 'csrfName', 'is_array($checkout)'] as $expected) {
    if (!str_contains($controller . $itemAdmin . $orderAdmin, $expected)) {
        throw new RuntimeException('Store CI4 validation, Smarty or CSRF contract is missing: ' . $expected);
    }
}
foreach (["styles: 'css/store.css'", "scripts: 'js/store.js'"] as $asset) {
    if (!str_contains($controller, $asset)) {
        throw new RuntimeException('Store page asset integration is missing: ' . $asset);
    }
}
foreach ([
    'NavigationIconCatalog::validationRule()',
    'NavigationIconCatalog::normalize',
    'NavigationIconCatalog::cssClass',
] as $expected) {
    if (!str_contains($itemAdmin . $controller . $catalogue, $expected)) {
        throw new RuntimeException('Store group icon allowlist contract is missing: ' . $expected);
    }
}
foreach ([
    'data-icon-picker',
    'data-icon-template-id="store-group-icon-options"',
    '<template id="store-group-icon-options">',
    "file='group_icon_picker.tpl'",
    '$group.iconClass',
] as $expected) {
    if (!str_contains($adminTemplate . $groupIconTemplate . $storeTemplate, $expected)) {
        throw new RuntimeException('Store group icon presentation is missing: ' . $expected);
    }
}
if (
    !str_contains($groupIconMigration, "fieldExists('icon', 'store_groups')")
    || !str_contains($schema, '`icon` varchar(64)')
) {
    throw new RuntimeException('Store group icon schema is incomplete for upgrades or fresh installations.');
}
foreach (['DOMParser', 'replaceChildren'] as $expected) {
    if (!str_contains($javascript, $expected)) {
        throw new RuntimeException('Store HTML fragment handling is incomplete: ' . $expected);
    }
}
if (str_contains($javascript, 'innerHTML')) {
    throw new RuntimeException('Store JavaScript must not use an unsafe HTML assignment sink.');
}
foreach (['FOR UPDATE', 'vp = COALESCE(vp, 0) - ?', "where('status', 'failed')", "'status' => 'refunded'", 'transBegin()'] as $expected) {
    if (!str_contains($orders, $expected)) {
        throw new RuntimeException('Atomic Store charge/refund contract is missing: ' . $expected);
    }
}
foreach (['RealmStatusReader', 'owned(', 'isConfigured(', 'delivery_item_ids'] as $expected) {
    if (!str_contains($service, $expected)) {
        throw new RuntimeException('Store realm, ownership or delivery preflight is missing: ' . $expected);
    }
}
foreach (['MAX_CHARACTERS_PER_REALM = 100', 'LIMIT ', 'EmulatorRegistry::for($realm->emulator)'] as $expected) {
    if (!str_contains($characters, $expected)) {
        throw new RuntimeException('Store character access is not safely bounded or emulator-aware: ' . $expected);
    }
}
foreach ([": 'partial'", 'could not be finalized', "Permission::fromString('store.remove_items')"] as $expected) {
    if (!str_contains($orders . $service . $itemAdmin, $expected)) {
        throw new RuntimeException('Store partial-delivery or destructive ACL protection is missing: ' . $expected);
    }
}
foreach (['sendItems(', 'sendCommand(', 'delivery_subject', 'delivery_body'] as $expected) {
    if (!str_contains($delivery . $console, $expected)) {
        throw new RuntimeException('Ingame SOAP delivery contract is missing: ' . $expected);
    }
}
if (preg_match('/\bmail\s*\(|service\([\'\"]email|smtp/i', $controller . $delivery . $console) === 1) {
    throw new RuntimeException('Store must not use website email or SMTP for item delivery.');
}
foreach (['JSON_THROW_ON_ERROR', 'preg_replace_callback', "'cms'", "'realmd'", "'realm'", 'assertSafeTemplate'] as $expected) {
    if (!str_contains($queries . $service . $orders, $expected)) {
        throw new RuntimeException('Restricted Store query or JSON contract is missing: ' . $expected);
    }
}
if (!str_contains($schema, 'CREATE TABLE `store_orders`') || str_contains($schema, 'CREATE TABLE `order_log`')) {
    throw new RuntimeException('Fresh installs must use the native Store order ledger only.');
}
foreach (['order_log', "dropTable('order_log'", 'normalizeStorePermissions', 'canViewOrders', 'view_orders'] as $expected) {
    if (!str_contains($migration, $expected)) {
        throw new RuntimeException('Store legacy data or ACL migration is incomplete: ' . $expected);
    }
}
foreach (['en', 'fr', 'es', 'ro', 'de'] as $locale) {
    $language = (string) file_get_contents($module . '/Language/' . $locale . '/Store.php');
    if (
        !str_contains($language, '$lang[')
        || !str_contains($language, "\$lang['groupIcon']")
        || !str_contains($language, 'return $lang;')
    ) {
        throw new RuntimeException('Store translation format is invalid for ' . $locale . '.');
    }
}
foreach (glob($module . '/Views/*.tpl') ?: [] as $template) {
    if (str_contains((string) file_get_contents($template), 'nofilter')) {
        throw new RuntimeException('Store Smarty templates must keep automatic escaping enabled.');
    }
}
foreach (['MX_Controller', 'CI_Model', '$_GET', '$_POST'] as $legacy) {
    if (str_contains($controller . $itemAdmin . $orderAdmin . $orders . $service, $legacy)) {
        throw new RuntimeException('Store retains a forbidden legacy runtime API: ' . $legacy);
    }
}

echo "Store module contract passed.\n";
