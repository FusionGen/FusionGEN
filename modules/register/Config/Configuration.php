<?php

return [
    'email_activation' => [
        'file' => 'Config/Settings.php',
        'type' => 'boolean',
        'label' => 'Register.configEmailActivation',
    ],
    'battle_net' => [
        'file' => 'Config/Settings.php',
        'type' => 'boolean',
        'label' => 'Register.configBattleNet',
    ],
    'battle_net_scheme' => [
        'file' => 'Config/Settings.php',
        'type' => 'choice',
        'label' => 'Register.configBattleNetScheme',
        'help' => 'Register.configBattleNetSchemeHelp',
        'choice_provider' => 'Modules\\Register\\Config\\BattleNetSchemeChoices',
    ],
    'activation_lifetime' => [
        'file' => 'Config/Settings.php',
        'type' => 'integer',
        'label' => 'Register.configActivationLifetime',
        'min' => 300,
        'max' => 604800,
    ],
    'request_threshold' => [
        'file' => 'Config/Settings.php',
        'type' => 'integer',
        'label' => 'Register.configRequestThreshold',
        'min' => 3,
        'max' => 1000,
    ],
    'block_duration' => [
        'file' => 'Config/Settings.php',
        'type' => 'integer',
        'label' => 'Register.configBlockDuration',
        'min' => 60,
        'max' => 86400,
    ],
];
