<?php

return [
    'arena_teams_limit' => [
        'file' => 'Config/PvpStatistics.php',
        'type' => 'integer',
        'label' => 'PvpStatistics.arenaTeamsLimit',
        'min' => 1,
        'max' => 100,
    ],
    'hk_players_limit' => [
        'file' => 'Config/PvpStatistics.php',
        'type' => 'integer',
        'label' => 'PvpStatistics.honorableKillsLimit',
        'min' => 1,
        'max' => 100,
    ],
];
