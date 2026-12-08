<?php

return [
    'max_vp_cost' => [
        'file' => 'Config/Settings.php',
        'type' => 'integer',
        'label' => 'Teleport.configMaxVpCost',
        'min' => 0,
        'max' => 2_000_000_000,
    ],
    'max_dp_cost' => [
        'file' => 'Config/Settings.php',
        'type' => 'integer',
        'label' => 'Teleport.configMaxDpCost',
        'min' => 0,
        'max' => 2_000_000_000,
    ],
    'max_gold_cost' => [
        'file' => 'Config/Settings.php',
        'type' => 'integer',
        'label' => 'Teleport.configMaxGoldCost',
        'min' => 0,
        'max' => 429_496,
    ],
    'request_ttl_seconds' => [
        'file' => 'Config/Settings.php',
        'type' => 'integer',
        'label' => 'Teleport.configRequestTtl',
        'min' => 60,
        'max' => 3600,
    ],
];
