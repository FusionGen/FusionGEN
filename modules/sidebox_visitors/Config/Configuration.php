<?php

return [
    'online_window_seconds' => [
        'file' => 'Config/Visitors.php',
        'type' => 'integer',
        'label' => 'SideboxVisitors.onlineWindow',
        'min' => 60,
        'max' => 3600,
    ],
    'refresh_interval' => [
        'file' => 'Config/Visitors.php',
        'type' => 'integer',
        'label' => 'SideboxVisitors.refreshInterval',
        'min' => 15,
        'max' => 300,
    ],
    'max_members' => [
        'file' => 'Config/Visitors.php',
        'type' => 'integer',
        'label' => 'SideboxVisitors.maxMembers',
        'min' => 1,
        'max' => 200,
    ],
];
