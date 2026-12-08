<?php

declare(strict_types=1);

return [
    'rotation_seconds' => [
        'file' => 'Config/Spotlight.php',
        'type' => 'integer',
        'label' => 'SideboxSpotlight.rotationSeconds',
        'min' => 0,
        'max' => 300,
    ],
    'cache_seconds' => [
        'file' => 'Config/Spotlight.php',
        'type' => 'integer',
        'label' => 'SideboxSpotlight.cacheSeconds',
        'min' => 0,
        'max' => 3600,
    ],
    'max_items' => [
        'file' => 'Config/Spotlight.php',
        'type' => 'integer',
        'label' => 'SideboxSpotlight.maxItems',
        'min' => 1,
        'max' => 100,
    ],
];
