<?php

declare(strict_types=1);

return [
    'shouts_per_page' => [
        'file' => 'Config/Shoutbox.php',
        'type' => 'integer',
        'label' => 'SideboxShoutbox.configShoutsPerPage',
        'min' => 1,
        'max' => 20,
    ],
    'refresh_interval' => [
        'file' => 'Config/Shoutbox.php',
        'type' => 'integer',
        'label' => 'SideboxShoutbox.configRefreshInterval',
        'min' => 15,
        'max' => 300,
    ],
    'post_rate_limit' => [
        'file' => 'Config/Shoutbox.php',
        'type' => 'integer',
        'label' => 'SideboxShoutbox.configPostRateLimit',
        'min' => 1,
        'max' => 30,
    ],
    'post_rate_window' => [
        'file' => 'Config/Shoutbox.php',
        'type' => 'integer',
        'label' => 'SideboxShoutbox.configPostRateWindow',
        'min' => 10,
        'max' => 3600,
    ],
    'read_rate_limit' => [
        'file' => 'Config/Shoutbox.php',
        'type' => 'integer',
        'label' => 'SideboxShoutbox.configReadRateLimit',
        'min' => 10,
        'max' => 600,
    ],
    'read_rate_window' => [
        'file' => 'Config/Shoutbox.php',
        'type' => 'integer',
        'label' => 'SideboxShoutbox.configReadRateWindow',
        'min' => 10,
        'max' => 3600,
    ],
];
