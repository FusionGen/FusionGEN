<?php

return [
    'pvp_players' => [
        'file' => 'Config/TopPvp.php',
        'type' => 'integer',
        'label' => 'SideboxToppvp.playersLimit',
        'min' => 1,
        'max' => 100,
    ],
    'pvp_realms' => [
        'file' => 'Config/TopPvp.php',
        'type' => 'integer_list',
        'label' => 'SideboxToppvp.realms',
        'min' => 1,
        'max' => 4_294_967_295,
    ],
];
