<?php

return [
    'delivery_subject' => [
        'file' => 'Config/Store.php',
        'type' => 'string',
        'label' => 'Store.configDeliverySubject',
    ],
    'delivery_body' => [
        'file' => 'Config/Store.php',
        'type' => 'string',
        'label' => 'Store.configDeliveryBody',
    ],
    'minimize_groups_by_default' => [
        'file' => 'Config/Store.php',
        'type' => 'boolean',
        'label' => 'Store.configMinimizeGroups',
    ],
    'catalog_cache_seconds' => [
        'file' => 'Config/Store.php',
        'type' => 'integer',
        'label' => 'Store.configCatalogCache',
        'min' => 0,
        'max' => 86400,
    ],
    'checkout_ttl_seconds' => [
        'file' => 'Config/Store.php',
        'type' => 'integer',
        'label' => 'Store.configCheckoutTtl',
        'min' => 60,
        'max' => 3600,
    ],
    'max_cart_items' => [
        'file' => 'Config/Store.php',
        'type' => 'integer',
        'label' => 'Store.configMaxCartItems',
        'min' => 1,
        'max' => 100,
    ],
    'checkout_preview_rate_limit' => [
        'file' => 'Config/Store.php',
        'type' => 'integer',
        'label' => 'Store.configCheckoutPreviewRateLimit',
        'min' => 1,
        'max' => 300,
    ],
    'purchase_rate_limit' => [
        'file' => 'Config/Store.php',
        'type' => 'integer',
        'label' => 'Store.configPurchaseRateLimit',
        'min' => 1,
        'max' => 300,
    ],
    'rate_limit_window_seconds' => [
        'file' => 'Config/Store.php',
        'type' => 'integer',
        'label' => 'Store.configRateLimitWindow',
        'min' => 10,
        'max' => 3600,
    ],
    'allow_console_products' => [
        'file' => 'Config/Store.php',
        'type' => 'boolean',
        'label' => 'Store.configAllowConsole',
    ],
    'allow_query_products' => [
        'file' => 'Config/Store.php',
        'type' => 'boolean',
        'label' => 'Store.configAllowQueries',
    ],
];
