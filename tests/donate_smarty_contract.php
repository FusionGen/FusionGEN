<?php

declare(strict_types=1);

use FusionGen\Rendering\SmartyRenderer;

defined('WRITEPATH') || define('WRITEPATH', sys_get_temp_dir() . DIRECTORY_SEPARATOR);

if (!function_exists('lang')) {
    function lang(string $key): string
    {
        return $key;
    }
}

require __DIR__ . '/../vendor/smarty/smarty/libs/Smarty.class.php';
require __DIR__ . '/../app/FusionGen/Localization/LanguagePhrase.php';
require __DIR__ . '/../app/FusionGen/Rendering/FusionGenSmartySecurity.php';
require __DIR__ . '/../app/FusionGen/Rendering/SmartyRenderer.php';

$compile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fusiongen-donate-smarty-' . bin2hex(random_bytes(8));
$views = __DIR__ . '/../modules/donate/Views';

try {
    $renderer = new SmartyRenderer($compile);
    $text = array_fill_keys([
        'title', 'intro', 'points', 'pay', 'noMethods', 'success', 'cancelled',
        'processing', 'checkoutFailed', 'adminTitle', 'packagesTitle', 'search',
        'searchPlaceholder', 'date', 'account', 'gateway', 'amount', 'orderId',
        'transactionId', 'payerEmail', 'statusLabel', 'actions', 'completeManually',
        'confirmManualCompletion', 'noTransactions', 'previous', 'next', 'transactionsTitle',
        'price', 'addPackage', 'editPackage', 'save', 'delete', 'confirmDeletePackage', 'noPackages',
    ], 'translated');

    $public = $renderer->render($views, 'donate.tpl', [
        'methods' => [[
            'slug' => 'paypal',
            'name' => 'PayPal',
            'currency' => 'EUR',
            'currencySign' => '€',
            'selected' => true,
            'payText' => 'translated',
            'processingText' => 'translated',
            'packages' => [['id' => 1, 'price' => '5.00', 'points' => 25]],
        ]],
        'hasMethods' => true,
        'status' => 'success',
        'errorMessage' => 'translated',
        'checkoutUrl' => 'https://fusiongen.test/donate/checkout',
        'csrfName' => 'csrf_token',
        'csrfHash' => '<unsafe-token>',
        'text' => $text,
    ]);
    if (!str_contains($public, '&lt;unsafe-token&gt;') || str_contains($public, '<unsafe-token>')) {
        throw new RuntimeException('Donate checkout values must remain Smarty-escaped.');
    }

    $renderer->render($views, 'admin_index.tpl', [
        'donations' => [[
            'id' => 1,
            'date' => '2026-08-11 12:00:00',
            'accountId' => 1,
            'gateway' => 'paypal',
            'amount' => '5.00',
            'currency' => 'EUR',
            'points' => 25,
            'orderId' => '<order>',
            'transactionId' => 'capture',
            'payerEmail' => 'payer@example.test',
            'status' => 'pending',
            'statusText' => 'Pending',
            'canComplete' => true,
            'completeUrl' => 'https://fusiongen.test/donate/admin/transactions/1/complete',
        ]],
        'hasDonations' => true,
        'search' => '',
        'searchUrl' => 'https://fusiongen.test/donate/admin',
        'packagesUrl' => 'https://fusiongen.test/donate/admin/packages',
        'previousUrl' => '',
        'nextUrl' => '',
        'hasPrevious' => false,
        'hasNext' => false,
        'message' => '',
        'error' => '',
        'csrfName' => 'csrf_token',
        'csrfHash' => 'token',
        'text' => $text,
    ]);

    $renderer->render($views, 'admin_packages.tpl', [
        'packages' => [[
            'id' => 1,
            'price' => '5.00',
            'points' => 25,
            'updateUrl' => 'https://fusiongen.test/donate/admin/packages/1',
            'editUrl' => 'https://fusiongen.test/donate/admin/packages/1/edit',
            'deleteUrl' => 'https://fusiongen.test/donate/admin/packages/1/delete',
        ]],
        'hasPackages' => true,
        'createUrl' => 'https://fusiongen.test/donate/admin/packages',
        'transactionsUrl' => 'https://fusiongen.test/donate/admin',
        'message' => '',
        'error' => '',
        'csrfName' => 'csrf_token',
        'csrfHash' => 'token',
        'text' => $text,
    ]);

    echo "Donate Smarty contract passed.\n";
} finally {
    foreach (glob($compile . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
        unlink($file);
    }
    if (is_dir($compile)) {
        rmdir($compile);
    }
}
