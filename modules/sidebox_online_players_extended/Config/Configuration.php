<?php

return [
    'bar_height' => [
        'file' => 'Config/OnlinePlayers.php',
        'type' => 'integer',
        'label' => 'SideboxOnlinePlayersExtended.barHeight',
        'min' => 8,
        'max' => 100,
    ],
    'auto_refresh' => [
        'file' => 'Config/OnlinePlayers.php',
        'type' => 'boolean',
        'label' => 'SideboxOnlinePlayersExtended.autoRefresh',
    ],
    'refresh_interval' => [
        'file' => 'Config/OnlinePlayers.php',
        'type' => 'integer',
        'label' => 'SideboxOnlinePlayersExtended.refreshInterval',
        'min' => 5,
        'max' => 300,
    ],
];
