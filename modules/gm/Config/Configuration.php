<?php

declare(strict_types=1);

return [
    'answer_title' => [
        'file' => 'Config/Settings.php',
        'type' => 'string',
        'label' => 'Gm.configAnswerTitle',
        'min' => 1,
        'max' => 120,
    ],
    'kick_command' => [
        'file' => 'Config/Settings.php',
        'type' => 'console_command',
        'label' => 'Gm.configKickCommand',
    ],
    'unstuck_position_x' => [
        'file' => 'Config/Settings.php',
        'type' => 'decimal',
        'label' => 'Gm.configPositionX',
    ],
    'unstuck_position_y' => [
        'file' => 'Config/Settings.php',
        'type' => 'decimal',
        'label' => 'Gm.configPositionY',
    ],
    'unstuck_position_z' => [
        'file' => 'Config/Settings.php',
        'type' => 'decimal',
        'label' => 'Gm.configPositionZ',
    ],
    'unstuck_orientation' => [
        'file' => 'Config/Settings.php',
        'type' => 'decimal',
        'label' => 'Gm.configOrientation',
    ],
    'unstuck_map' => [
        'file' => 'Config/Settings.php',
        'type' => 'integer',
        'label' => 'Gm.configMap',
        'min' => 0,
        'max' => 100000,
    ],
    'log_limit' => [
        'file' => 'Config/Settings.php',
        'type' => 'integer',
        'label' => 'Gm.configLogLimit',
        'min' => 10,
        'max' => 1000,
    ],
    'ticket_list_limit' => [
        'file' => 'Config/Settings.php',
        'type' => 'integer',
        'label' => 'Gm.configTicketListLimit',
        'min' => 10,
        'max' => 5000,
    ],
    'ban_list_limit' => [
        'file' => 'Config/Settings.php',
        'type' => 'integer',
        'label' => 'Gm.configBanListLimit',
        'min' => 10,
        'max' => 5000,
    ],
];
