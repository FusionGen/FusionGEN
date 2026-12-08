<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$module = $root . '/modules/donate';
$manifest = json_decode((string) file_get_contents($module . '/manifest.json'), true, 512, JSON_THROW_ON_ERROR);
$routes = (string) file_get_contents($module . '/Config/Routes.php');
$public = (string) file_get_contents($module . '/Controllers/DonateController.php');
$admin = (string) file_get_contents($module . '/Controllers/DonateAdminController.php');
$webhook = (string) file_get_contents($module . '/Controllers/PayPalWebhookController.php');
$repository = (string) file_get_contents($module . '/Infrastructure/DonationRepository.php');
$packages = (string) file_get_contents($module . '/Infrastructure/DonationPackageRepository.php');
$services = (string) file_get_contents($module . '/Config/Services.php');
$paypal = (string) file_get_contents($module . '/Infrastructure/PayPalApiClient.php');
$discovery = (string) file_get_contents($module . '/Gateways/GatewayDiscovery.php');
$javascript = (string) file_get_contents($module . '/Assets/js/donate.js');
$migration = (string) file_get_contents($root . '/app/Database/Migrations/2026-08-11-000005_CreateDonations.php');
$schema = (string) file_get_contents($root . '/install/SQL/database.sql');
$filters = (string) file_get_contents($root . '/app/Config/Filters.php');

require_once $module . '/Domain/DonationPackage.php';
$amountContract = new Modules\Donate\Domain\DonationPackage(1, 501, 25);
if ($amountContract->decimalAmount() !== '5.01') {
    throw new RuntimeException('Donation packages must convert minor currency units without floating-point arithmetic.');
}

if (is_dir($root . '/application/modules/donate')) {
    $legacyFiles = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(
        $root . '/application/modules/donate',
        FilesystemIterator::SKIP_DOTS,
    ));
    foreach ($legacyFiles as $legacyFile) {
        if ($legacyFile->isFile()) {
            throw new RuntimeException('The migrated Donate module must not retain CI3 files.');
        }
    }
}

foreach (['view', 'view_admin', 'manage_packages', 'complete_manually'] as $permission) {
    if (!isset($manifest['permissions'][$permission])) {
        throw new RuntimeException('Donate manifest permission is missing: ' . $permission);
    }
}
if (isset($manifest['roles']) || isset($manifest['routeProvider'], $manifest['namespace'])) {
    throw new RuntimeException('Donate must use group permissions and automatic module conventions.');
}
foreach (['Config/Donation.php', 'Config/PayPal.php'] as $configuration) {
    if (!is_file($module . '/' . $configuration)) {
        throw new RuntimeException('Operator-owned Donate configuration is missing: ' . $configuration);
    }
}
$paypalConfiguration = require $module . '/Config/PayPal.php';
foreach (['client_id', 'client_secret', 'webhook_id'] as $secret) {
    if (($paypalConfiguration[$secret] ?? null) !== '') {
        throw new RuntimeException('Committed PayPal configuration must not contain credentials.');
    }
}
foreach ([
    "'donate/checkout'",
    "'donate/return/(:segment)'",
    "'donate/cancel/(:segment)'",
    "'donate/paypal/webhook'",
    "'donate/admin'",
    "'donate/admin/packages/(:num)/delete'",
    "'donate/admin/transactions/(:num)/complete'",
] as $route) {
    if (!str_contains($routes, $route)) {
        throw new RuntimeException('Required Donate route is missing: ' . $route);
    }
}
foreach (['donate_', "'paymentGateway'", 'ModuleRuntimeRegistry', 'instanceof PaymentGateway'] as $expected) {
    if (!str_contains($discovery, $expected)) {
        throw new RuntimeException('Automatic Donate gateway discovery is incomplete: ' . $expected);
    }
}
foreach (['enabledSlugs()', "implode(',', \$enabledGateways)", 'gatewayReturn', 'gatewayCancel'] as $expected) {
    if (!str_contains($public, $expected)) {
        throw new RuntimeException('Gateway-neutral checkout handling is incomplete: ' . $expected);
    }
}
foreach (['validateData(', 'csrfName', 'smartyRenderer', 'themePageRenderer', 'isAJAX()'] as $expected) {
    if (!str_contains($public . $admin, $expected)) {
        throw new RuntimeException('Donate CI4 validation, Smarty or AJAX contract is missing: ' . $expected);
    }
}
foreach (["styles: 'css/donate.css'", "scripts: 'js/donate.js'"] as $asset) {
    if (!str_contains($public, $asset)) {
        throw new RuntimeException('Donate page asset integration is missing: ' . $asset);
    }
}
if (!str_contains($public, "'csrfHash' => csrf_hash()")) {
    throw new RuntimeException('Donate AJAX responses must renew the CI4 CSRF token.');
}
foreach (['csrfHash', 'input[type="hidden"]', 'X-Requested-With'] as $expected) {
    if (!str_contains($javascript, $expected)) {
        throw new RuntimeException('Donate AJAX CSRF renewal is missing: ' . $expected);
    }
}
foreach (['verifyWebhook(', 'PAYMENT.CAPTURE.COMPLETED', 'MAX_BODY_BYTES'] as $expected) {
    if (!str_contains($webhook, $expected)) {
        throw new RuntimeException('PayPal webhook hardening is missing: ' . $expected);
    }
}
foreach (['FOR UPDATE', 'COALESCE(dp, 0) + ?', 'transStart()', 'gateway_transaction_id'] as $expected) {
    if (!str_contains($repository, $expected)) {
        throw new RuntimeException('Atomic donation crediting is missing: ' . $expected);
    }
}
foreach (['CacheInterface', 'CACHE_KEY', 'cache->get(', 'cache->save(', 'cache->delete(', "service('fusionDataCache')"] as $expected) {
    if (!str_contains($packages . $services, $expected)) {
        throw new RuntimeException('Donation package cache is incomplete: ' . $expected);
    }
}
foreach (['if (!$inserted)', '$id <= 0', 'pending donation could not be created'] as $expected) {
    if (!str_contains($repository, $expected)) {
        throw new RuntimeException('Pending donation persistence is not fail-closed: ' . $expected);
    }
}
foreach (['/v2/checkout/orders', '/capture', 'PayPal-Request-Id', 'hash_equals', 'https://api-m.'] as $expected) {
    if (!str_contains($paypal . $public, $expected)) {
        throw new RuntimeException('Verified PayPal Orders v2 handling is missing: ' . $expected);
    }
}
if (
    !str_contains($filters, "'donate/paypal/webhook'")
    || !str_contains($webhook, 'verifyWebhook(')
) {
    throw new RuntimeException('The signature-verified PayPal webhook must bypass browser CSRF.');
}
if (!str_contains($schema, 'CREATE TABLE `donations`') || str_contains($schema, 'CREATE TABLE `paypal_logs`')) {
    throw new RuntimeException('Fresh installs must use the gateway-neutral donation ledger only.');
}
foreach (['paypal_logs', "dropTable('paypal_logs'", 'normalizeDonatePermissions'] as $expected) {
    if (!str_contains($migration, $expected)) {
        throw new RuntimeException('Donate legacy data migration is incomplete: ' . $expected);
    }
}
foreach (['en', 'fr', 'es', 'ro', 'de'] as $locale) {
    $language = (string) file_get_contents($module . '/Language/' . $locale . '/Donate.php');
    if (!str_contains($language, '$lang[') || !str_contains($language, 'return $lang;')) {
        throw new RuntimeException('Donate translation format is invalid for ' . $locale . '.');
    }
}
foreach (glob($module . '/Views/*.tpl') ?: [] as $template) {
    if (str_contains((string) file_get_contents($template), 'nofilter')) {
        throw new RuntimeException('Donate Smarty templates must keep automatic escaping enabled.');
    }
}
if (!is_file($root . '/themes/default/modules/donate/donate.tpl')) {
    throw new RuntimeException('Default theme must provide its legacy-compatible Donate view override.');
}
foreach (['MX_Controller', 'CI_Model', '$_GET', '$_POST', 'PayPal\\Api', 'PayPal\\Rest'] as $legacy) {
    if (str_contains($public . $admin . $webhook . $repository . $paypal, $legacy)) {
        throw new RuntimeException('Donate retains a forbidden legacy runtime API: ' . $legacy);
    }
}

echo "Donate module contract passed.\n";
