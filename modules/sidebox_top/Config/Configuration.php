<?php

declare(strict_types=1);

return [
    'player_limit' => [
        'file' => 'Config/Top.php',
        'type' => 'integer',
        'label' => 'SideboxTop.playerLimit',
        'min' => 1,
        'max' => 50,
    ],
    'cache_seconds' => [
        'file' => 'Config/Top.php',
        'type' => 'integer',
        'label' => 'SideboxTop.cacheSeconds',
        'min' => 0,
        'max' => 86_400,
    ],
    'realm_ids' => [
        'file' => 'Config/Top.php',
        'type' => 'integer_list',
        'allow_empty_list' => true,
        'label' => 'SideboxTop.realms',
        'min' => 1,
        'max' => 4_294_967_295,
    ],
];
