<?php

// Operator-editable SellApp standalone-charge settings. Never commit live credentials.
return [
    'enabled' => false,
    'api_key' => '',
    'store' => '',
    'webhook_secret' => '',
    'currency' => 'EUR',
    'currency_sign' => '€',
    'crypto_methods' => [
        'BTCPAY',
        'COINBASE',
        'LIFI',
        'BTC',
        'LTC',
        'ETH',
        'XMR',
        'SOL',
        'ADA',
        'BNB',
        'TRX',
        'MATIC',
        'ETH_USDT',
        'ETH_USDC',
        'BNB_USDT',
        'BNB_USDC',
        'TRX_USDT',
        'TRX_USDC',
        'SOL_USDT',
        'SOL_USDC',
    ],
    'webhook_tolerance' => 300,
];
