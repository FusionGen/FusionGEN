<?php

return [
    'auto_refresh' => [
        'file' => 'Config/Status.php',
        'type' => 'boolean',
        'label' => 'SideboxStatus.autoRefresh',
    ],
    'refresh_interval' => [
        'file' => 'Config/Status.php',
        'type' => 'integer',
        'label' => 'SideboxStatus.refreshInterval',
        'min' => 5,
        'max' => 300,
    ],
];
