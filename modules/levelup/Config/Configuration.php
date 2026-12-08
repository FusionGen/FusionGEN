<?php

declare(strict_types=1);

return [
    'level_prices' => [
        'file' => 'Config/Levelup.php',
        'type' => 'integer_map',
        'label' => 'Levelup.configLevelPrices',
        'key_min' => 1,
        'key_max' => 255,
        'min' => 0,
        'max' => 2_000_000_000,
    ],
    'expansion_level_caps' => [
        'file' => 'Config/Levelup.php',
        'type' => 'integer_map',
        'label' => 'Levelup.configExpansionLevelCaps',
        'key_min' => 0,
        'key_max' => 11,
        'min' => 1,
        'max' => 255,
        'required_keys' => [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11],
    ],
    'request_ttl_seconds' => [
        'file' => 'Config/Levelup.php',
        'type' => 'integer',
        'label' => 'Levelup.configRequestTtl',
        'min' => 60,
        'max' => 3_600,
    ],
    'lock_wait_seconds' => [
        'file' => 'Config/Levelup.php',
        'type' => 'integer',
        'label' => 'Levelup.configLockWait',
        'min' => 0,
        'max' => 5,
    ],
];
