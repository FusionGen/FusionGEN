<?php

declare(strict_types=1);

return [
    'style' => [
        'file' => 'Config/Discord.php',
        'type' => 'integer',
        'label' => 'SideboxDiscord.style',
        'min' => 0,
        'max' => 4,
    ],
    'server_id' => [
        'file' => 'Config/Discord.php',
        'type' => 'numeric_identifier',
        'label' => 'SideboxDiscord.serverId',
        'min' => 17,
        'max' => 20,
    ],
    'invite_link' => [
        'file' => 'Config/Discord.php',
        'type' => 'trusted_https_url',
        'label' => 'SideboxDiscord.inviteLink',
        'max' => 255,
        'allowed_hosts' => [
            'discord.com',
            'discord.gg',
            'www.discord.com',
        ],
    ],
];
