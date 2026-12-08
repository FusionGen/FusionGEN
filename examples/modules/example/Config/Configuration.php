<?php

declare(strict_types=1);

return [
    'enabled' => [
        'file' => 'Config/Settings.php',
        'type' => 'boolean',
        'label' => 'Example.configEnabled',
        'help' => 'Example.configEnabledHelp',
    ],
    'max_name_length' => [
        'file' => 'Config/Settings.php',
        'type' => 'integer',
        'label' => 'Example.configMaxNameLength',
        'help' => 'Example.configMaxNameLengthHelp',
        'min' => 2,
        'max' => 80,
    ],
];
