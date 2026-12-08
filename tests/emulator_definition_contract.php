<?php

declare(strict_types=1);

use FusionGen\Emulators\EmulatorRegistry;

require __DIR__ . '/../vendor/autoload.php';

$slugs = [
    'azerothcore',
    'azerothcore_old',
    'cmangos',
    'mangos_one_two',
    'mangos_three',
    'mangos_zero',
    'oregoncore',
    'skyfire',
    'skyfire_old',
    'trinity',
    'trinity_bfa',
    'trinity_cata',
    'trinity_cata_preservation',
    'trinity_cataclassic',
    'trinity_df',
    'trinity_forever',
    'trinity_legion',
    'trinity_mid',
    'trinity_old',
    'trinity_sl',
    'trinity_tww',
    'trinity_wotlkclassic',
    'vmangos',
];
if (EmulatorRegistry::slugs() !== $slugs) {
    throw new RuntimeException('The registry does not contain every supported emulator definition.');
}

foreach ($slugs as $slug) {
    $definition = EmulatorRegistry::for($slug);
    if ($definition->slug !== $slug || $definition->displayName === '') {
        throw new RuntimeException('Native emulator identity is invalid: ' . $slug);
    }
    if ($definition->accountCredentials?->maximumPasswordLength !== 16) {
        throw new RuntimeException(
            'Unverified emulator password maximum must remain 16: ' . $slug,
        );
    }
    foreach (['account', 'characters', 'item_template', 'guild', 'guild_member'] as $table) {
        $definition->table($table);
    }
    foreach (['guid', 'account', 'name', 'race', 'class', 'gender', 'level', 'zone', 'online', 'money'] as $column) {
        $definition->column('characters', $column);
    }
    foreach (['entry', 'name', 'Quality', 'InventoryType', 'RequiredLevel', 'ItemLevel'] as $column) {
        $definition->column('item_template', $column);
    }
    foreach (['get_inventory_item', 'get_account_id', 'account_by_id', 'get_account', 'get_guild', 'get_guild_members', 'sidebox_online_population'] as $query) {
        $definition->query($query);
    }
    if (
        $definition->console->transport !== 'soap'
        || $definition->console->healthCheckCommand !== '.server info'
        || $definition->console->itemDeliveryCommand !== 'send items'
        || $definition->console->characterLevelCommand === ''
    ) {
        throw new RuntimeException('Emulator console contract is invalid: ' . $slug);
    }
}

if (
    EmulatorRegistry::for('vmangos')->console->levelCommand('Tester', 40, 60)
    !== '.character level Tester 60'
) {
    throw new RuntimeException('VMaNGOS lost its console-enabled absolute level command.');
}
if (
    EmulatorRegistry::for('azerothcore')->console->levelCommand('Tester', 40, 60)
    !== '.character level Tester 60'
) {
    throw new RuntimeException('AzerothCore lost its absolute level command.');
}

if (EmulatorRegistry::for('vmangos')->column('guild', 'guildid') !== 'guild_id') {
    throw new RuntimeException('VMaNGOS lost its underscore-based guild schema.');
}
if (EmulatorRegistry::for('vmangos')->column('item_template', 'ItemLevel') !== 'item_level') {
    throw new RuntimeException('VMaNGOS lost its underscore-based item schema.');
}
$vmangos = EmulatorRegistry::for('vmangos');
if (
    $vmangos->column('characters', 'totalKills') !== 'honor_stored_hk'
    || $vmangos->column('characters', 'totalHonorPoints') !== 'honor_rank_points'
    || $vmangos->hasColumn('characters', 'todayKills')
    || $vmangos->hasColumn('characters', 'yesterdayKills')
    || !str_contains($vmangos->query('pvp_honorable_kills'), 'honor_stored_hk AS kills')
    || str_contains($vmangos->query('pvp_honorable_kills'), 'honor_rank_points AS kills')
) {
    throw new RuntimeException('VMaNGOS PvP columns do not match its character schema.');
}
if (EmulatorRegistry::for('cmangos')->column('account_banned', 'id') !== 'account_id') {
    throw new RuntimeException('CMaNGOS lost its account-ban schema.');
}
if (EmulatorRegistry::for('trinity_cata_preservation')->column('account_access', 'id') !== 'AccountID') {
    throw new RuntimeException('Cataclysm Preservation lost its current RBAC account column.');
}
if (EmulatorRegistry::for('oregoncore')->console->uri !== 'urn:Oregon') {
    throw new RuntimeException('OregonCore lost its own SOAP dialect.');
}
if (EmulatorRegistry::for('skyfire')->console->uri !== 'urn:SF') {
    throw new RuntimeException('SkyFire lost its own SOAP dialect.');
}
if (EmulatorRegistry::for('cmangos')->console->uri !== 'urn:MaNGOS') {
    throw new RuntimeException('CMaNGOS lost its own SOAP dialect.');
}
if (!EmulatorRegistry::for('trinity')->hasQuery('get_item')) {
    throw new RuntimeException('Trinity item-template capability was not detected.');
}
if (EmulatorRegistry::for('trinity_tww')->hasQuery('get_item')) {
    throw new RuntimeException('Trinity TWW must not inherit an unsupported legacy item query.');
}

echo 'Emulator definition contract passed.' . PHP_EOL;
