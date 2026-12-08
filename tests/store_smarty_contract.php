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

$compile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fusiongen-store-smarty-' . bin2hex(random_bytes(8));
$views = __DIR__ . '/../modules/store/Views';
$text = require __DIR__ . '/../modules/store/Language/en/Store.php';

try {
    $renderer = new SmartyRenderer($compile);
    $item = [
        'id' => 1, 'name' => '<unsafe-name>', 'description' => 'Description', 'quality' => 4,
        'vp_price' => 5, 'dp_price' => 2, 'realm_id' => 1, 'category_id' => 1, 'group_id' => 1,
        'group_title' => 'Weapons', 'icon_url' => 'https://example.test/icon.jpg',
        'tooltip_url' => 'https://example.test/tooltip', 'type' => 'item',
    ];
    $public = $renderer->render($views, 'store.tpl', [
        'realms' => [[
            'id' => 1,
            'name' => 'Realm',
            'categories' => [[
                'id' => 1,
                'title' => 'Weapons',
                'icon' => 'shield',
                'iconClass' => 'fa fa-shield',
                'groups' => [],
                'items' => [$item],
            ]],
            'items' => [],
        ]],
        'hasRealms' => true,
        'vp' => 10,
        'dp' => 10,
        'minimize' => false,
        'checkoutUrl' => 'https://example.test/store/checkout',
        'csrfName' => 'csrf_token',
        'csrfHash' => '<unsafe-token>',
        'text' => $text,
    ]);
    if (
        !str_contains($public, '&lt;unsafe-name&gt;')
        || !str_contains($public, '&lt;unsafe-token&gt;')
        || !str_contains($public, 'fa fa-shield store-group__icon')
    ) {
        throw new RuntimeException('Store catalogue and CSRF values must remain Smarty-escaped.');
    }

    $renderer->render($views, 'checkout.tpl', [
        'lines' => [[
            'index' => 0, 'name' => 'Sword', 'realm_name' => 'Realm', 'price' => 5,
            'currency' => 'vp', 'needs_character' => true,
            'characters' => [['guid' => 1, 'name' => 'Hero', 'zone' => 'Stormwind', 'online' => false]],
        ]],
        'count' => 1, 'vp' => 5, 'dp' => 0,
        'payUrl' => 'https://example.test/store/pay', 'reference' => str_repeat('a', 64),
        'csrfName' => 'csrf_token', 'csrfHash' => 'token', 'text' => $text,
    ]);
    $renderer->render($views, 'success.tpl', ['orderId' => 1, 'text' => $text]);
    $renderer->render($views, 'failure.tpl', ['message' => '<failure>']);

    $adminItem = [
        'form_type' => 'item', 'realm_name' => 'Realm', 'group_name' => 'Weapons',
        'id' => 1, 'name' => 'Sword', 'type' => 'item', 'item_ids' => '25', 'description' => '',
        'quality' => 4, 'vp_price' => 5, 'dp_price' => 0, 'realm_id' => 1, 'group_id' => 1,
        'icon' => 'inv_sword_04', 'query' => '', 'query_database' => 'realm',
        'query_need_character' => true, 'command' => '', 'command_need_character' => true,
        'require_character_offline' => false, 'edit_url' => '/edit', 'delete_url' => '/delete',
    ];
    $renderer->render($views, 'admin_items.tpl', [
        'items' => [$adminItem], 'hasItems' => true,
        'groups' => [[
            'id' => 1,
            'title' => 'Weapons',
            'title_en' => 'Weapons',
            'kind' => 'category',
            'parent_title' => '',
            'edit_url' => '/groups/1',
            'icon' => 'shield',
            'iconClass' => 'fa fa-shield',
            'order' => 1,
            'update_url' => '/group',
            'delete_url' => '/group/delete',
        ]],
        'groupIcons' => ['shield', 'star'],
        'hasGroups' => true, 'newItemUrl' => '/new', 'createGroupUrl' => '/groups', 'ordersUrl' => '/orders',
        'locales' => ['en', 'fr', 'es', 'ro', 'de'],
        'message' => '', 'error' => '', 'csrfName' => 'csrf_token', 'csrfHash' => 'token', 'text' => $text,
    ]);
    $renderer->render($views, 'admin_item_form.tpl', [
        'item' => $adminItem, 'isEdit' => true, 'action' => '/edit', 'indexUrl' => '/items',
        'groups' => [['id' => 1, 'title' => 'Weapons', 'option_title' => 'Weapons', 'order' => 1]],
        'realms' => [['id' => 1, 'name' => 'Realm']], 'allowCommands' => true, 'allowQueries' => true,
        'locales' => ['en', 'fr', 'es', 'ro', 'de'],
        'csrfName' => 'csrf_token', 'csrfHash' => 'token', 'text' => $text,
    ]);
    $renderer->render($views, 'admin_orders.tpl', [
        'orders' => [[
            'id' => 1, 'created_at' => '2026-08-11 12:00:00', 'account_id' => 1,
            'account_name' => 'Account', 'vp_cost' => 5, 'dp_cost' => 0, 'status' => 'failed',
            'lines' => [['name' => 'Sword', 'character' => 'Hero', 'realm' => 1]],
            'failure' => 'Delivery error', 'can_refund' => true, 'refund_url' => '/refund',
        ]],
        'hasOrders' => true, 'search' => '', 'status' => '', 'searchUrl' => '/orders', 'itemsUrl' => '/items',
        'hasPrevious' => false, 'hasNext' => false, 'previousUrl' => '', 'nextUrl' => '',
        'message' => '', 'error' => '', 'csrfName' => 'csrf_token', 'csrfHash' => 'token', 'text' => $text,
    ]);

    echo "Store Smarty contract passed.\n";
} finally {
    foreach (glob($compile . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
        unlink($file);
    }
    if (is_dir($compile)) {
        rmdir($compile);
    }
}
