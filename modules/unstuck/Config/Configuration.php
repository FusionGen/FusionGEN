<?php

declare(strict_types=1);

return [
    'price_vote_points' => [
        'file' => 'Config/Unstuck.php',
        'type' => 'integer',
        'label' => 'Unstuck.configPriceVotePoints',
        'min' => 0,
        'max' => 2_000_000_000,
    ],
    'request_ttl_seconds' => [
        'file' => 'Config/Unstuck.php',
        'type' => 'integer',
        'label' => 'Unstuck.configRequestTtl',
        'min' => 60,
        'max' => 3_600,
    ],
    'attempt_revive' => [
        'file' => 'Config/Unstuck.php',
        'type' => 'boolean',
        'label' => 'Unstuck.configAttemptRevive',
    ],
    'revive_command' => [
        'file' => 'Config/Unstuck.php',
        'type' => 'console_command',
        'label' => 'Unstuck.configReviveCommand',
    ],
    'home_orientation' => [
        'file' => 'Config/Unstuck.php',
        'type' => 'decimal',
        'label' => 'Unstuck.configHomeOrientation',
    ],
];
