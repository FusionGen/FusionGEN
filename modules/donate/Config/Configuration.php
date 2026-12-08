<?php

return [
    'default_gateway' => [
        'file' => 'Config/Donation.php',
        'type' => 'choice',
        'label' => 'Donate.configDefaultGateway',
        'help' => 'Donate.configDefaultGatewayHelp',
        'choice_provider' => 'Modules\\Donate\\Config\\DefaultGatewayChoices',
    ],
    'admin_page_size' => [
        'file' => 'Config/Donation.php',
        'type' => 'integer',
        'label' => 'Donate.configAdminPageSize',
        'min' => 10,
        'max' => 100,
    ],
    'enabled' => [
        'file' => 'Config/PayPal.php',
        'type' => 'boolean',
        'label' => 'Donate.configPayPalEnabled',
    ],
    'mode' => [
        'file' => 'Config/PayPal.php',
        'type' => 'choice',
        'label' => 'Donate.configPayPalMode',
        'help' => 'Donate.configPayPalModeHelp',
        'choice_provider' => 'Modules\\Donate\\Config\\PayPalModeChoices',
    ],
    'currency' => [
        'file' => 'Config/PayPal.php',
        'type' => 'currency_code',
        'label' => 'Donate.configCurrency',
    ],
    'currency_sign' => [
        'file' => 'Config/PayPal.php',
        'type' => 'string',
        'label' => 'Donate.configCurrencySign',
        'min' => 0,
        'max' => 8,
    ],
];
