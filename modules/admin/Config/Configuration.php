<?php

return [
    'automatic_checks' => [
        'file' => 'Config/Updates.php',
        'type' => 'boolean',
        'label' => 'Admin.automaticUpdateChecks',
    ],
    'check_interval_hours' => [
        'file' => 'Config/Updates.php',
        'type' => 'integer',
        'label' => 'Admin.updateCheckIntervalHours',
        'min' => 1,
        'max' => 168,
    ],
    'automatic' => [
        'file' => 'Config/Backups.php',
        'type' => 'boolean',
        'label' => 'Admin.automaticBackups',
    ],
    'interval_hours' => [
        'file' => 'Config/Backups.php',
        'type' => 'integer',
        'label' => 'Admin.backupIntervalHours',
        'min' => 1,
        'max' => 8760,
    ],
    'max_keep' => [
        'file' => 'Config/Backups.php',
        'type' => 'integer',
        'label' => 'Admin.backupMaxKeep',
        'min' => 1,
        'max' => 100,
    ],
];
