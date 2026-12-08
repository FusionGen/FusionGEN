<?php

declare(strict_types=1);

return [
    'target_timestamp' => [
        'file' => 'Config/Countdown.php',
        'type' => 'integer',
        'label' => 'SideboxCountdown.targetTimestamp',
        'min' => 0,
        'max' => 4_102_444_800,
    ],
    'show_seconds' => [
        'file' => 'Config/Countdown.php',
        'type' => 'boolean',
        'label' => 'SideboxCountdown.showSeconds',
    ],
    'message' => [
        'file' => 'Config/Countdown.php',
        'type' => 'localized_string',
        'label' => 'SideboxCountdown.message',
        'help' => 'SideboxCountdown.messageHelp',
        'min' => 0,
        'max' => 160,
    ],
    'completed_message' => [
        'file' => 'Config/Countdown.php',
        'type' => 'localized_string',
        'label' => 'SideboxCountdown.completedMessage',
        'help' => 'SideboxCountdown.completedMessageHelp',
        'min' => 0,
        'max' => 160,
    ],
];
