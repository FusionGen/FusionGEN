<?php

declare(strict_types=1);

return [
    'limit' => [
        'file' => 'Config/Topvoters.php',
        'type' => 'integer',
        'label' => 'SideboxTopvoters.limit',
        'min' => 1,
        'max' => 50,
    ],
    'cache_seconds' => [
        'file' => 'Config/Topvoters.php',
        'type' => 'integer',
        'label' => 'SideboxTopvoters.cacheSeconds',
        'min' => 0,
        'max' => 86_400,
    ],
];
