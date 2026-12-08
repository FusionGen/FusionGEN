<?php

declare(strict_types=1);

use FusionGen\Emulators\EmulatorRegistry;

require dirname(__DIR__) . '/vendor/autoload.php';

$requiredColumns = [
    'account' => ['id', 'username', 'email', 'expansion'],
    'account_banned' => ['id', 'bandate', 'unbandate', 'bannedby', 'banreason', 'active'],
    'characters' => [
        'guid',
        'account',
        'name',
        'race',
        'class',
        'gender',
        'level',
        'zone',
        'online',
        'money',
        'position_x',
        'position_y',
        'position_z',
        'orientation',
        'map',
    ],
    'guild' => ['guildid', 'name', 'leaderguid'],
    'guild_member' => ['guildid', 'guid'],
    'item_template' => ['entry', 'name', 'Quality', 'RequiredLevel', 'ItemLevel'],
];

foreach (EmulatorRegistry::slugs() as $slug) {
    $definition = EmulatorRegistry::for($slug);
    foreach ($requiredColumns as $table => $columns) {
        $definition->table($table);
        foreach ($columns as $column) {
            $definition->column($table, $column);
        }
    }

    $credentials = $definition->accountCredentials;
    if (
        $credentials === null
        || !$definition->ownsPhysicalColumn('account', $credentials->passwordColumn)
        || ($credentials->saltColumn !== null
            && !$definition->ownsPhysicalColumn('account', $credentials->saltColumn))
    ) {
        throw new RuntimeException($slug . ' account credentials do not belong to its own account mapping.');
    }

    if ($definition->hasTable('account_logons')) {
        foreach (['accountId', 'last_ip', 'last_login', 'loginSource'] as $column) {
            if (!$definition->hasColumn('account_logons', $column)) {
                throw new RuntimeException($slug . ' account-logon mapping is incomplete: ' . $column);
            }
        }
    }

    if ($definition->hasTable('ip_banned')) {
        foreach (['ip', 'bandate', 'unbandate', 'bannedby', 'banreason'] as $column) {
            $definition->column('ip_banned', $column);
        }
    }

    $honorableKills = $definition->query('pvp_honorable_kills');
    foreach (['guid', 'name', 'level', 'race', 'class', 'gender', 'totalKills'] as $column) {
        $mapped = $definition->column('characters', $column);
        if (stripos($honorableKills, $mapped) === false) {
            throw new RuntimeException(sprintf(
                '%s honorable-kill query ignores its own characters.%s mapping.',
                $slug,
                $column,
            ));
        }
    }

    $population = $definition->query('sidebox_online_population');
    foreach (['race', 'online'] as $column) {
        $mapped = $definition->column('characters', $column);
        if (stripos($population, $mapped) === false) {
            throw new RuntimeException(sprintf(
                '%s population query ignores its own characters.%s mapping.',
                $slug,
                $column,
            ));
        }
    }

    foreach (['get_account_id', 'account_by_id', 'get_account'] as $query) {
        $sql = $definition->query($query);
        foreach (['id', 'username', 'email', 'expansion'] as $column) {
            $mapped = $definition->column('account', $column);
            if (stripos($sql, $mapped) === false) {
                throw new RuntimeException(sprintf(
                    '%s query %s ignores its own account.%s mapping.',
                    $slug,
                    $query,
                    $column,
                ));
            }
        }
    }

    if ($definition->hasQuery('get_item')) {
        $itemQuery = $definition->query('get_item');
        foreach (['entry', 'name', 'Quality', 'RequiredLevel', 'ItemLevel'] as $column) {
            $mapped = $definition->column('item_template', $column);
            if (stripos($itemQuery, $mapped) === false) {
                throw new RuntimeException(sprintf(
                    '%s item query ignores its own item_template.%s mapping.',
                    $slug,
                    $column,
                ));
            }
        }
    }
}

if (EmulatorRegistry::for('oregoncore')->hasTable('ip_banned')) {
    throw new RuntimeException('OregonCore must not inherit an IP-ban table from another emulator.');
}

$banRepository = (string) file_get_contents(
    dirname(__DIR__) . '/modules/gm/Infrastructure/AccountBanRepository.php',
);
foreach (['supportsIpBans()', "hasTable('ip_banned')", "hasColumn('ip_banned'", 'does not define an IP-ban schema'] as $expected) {
    if (!str_contains($banRepository, $expected)) {
        throw new RuntimeException('IP-ban capability handling is incomplete: ' . $expected);
    }
}

echo 'Emulator consumer contract passed.' . PHP_EOL;
