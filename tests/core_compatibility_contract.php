<?php

declare(strict_types=1);

use CodeIgniter\HTTP\CURLRequest;
use FusionGen\Emulators\EmulatorRegistry;
use FusionGen\Realms\RealmCharacterProfileReader;
use FusionGen\Realms\RealmDescriptor;
use FusionGen\Wow\CharacterFaction;
use FusionGen\Wow\ItemDataEdition;
use FusionGen\Wow\WowheadItemDataClient;

require dirname(__DIR__) . '/vendor/autoload.php';
$root = dirname(__DIR__);
$profiles = (new ReflectionClass(RealmCharacterProfileReader::class))->newInstanceWithoutConstructor();
$normalize = new ReflectionMethod($profiles, 'normalizeCharacter');
$trinity = EmulatorRegistry::for('trinity');
foreach (['', '  '] as $emptyName) {
    $deleted = $normalize->invoke($profiles, ['name' => $emptyName, 'deleteInfos_Name' => 'Deleted hero'], $trinity);
    if ($deleted['name'] !== 'Deleted hero') {
        throw new RuntimeException('A mapped soft-deleted character name must remain visible in its tooltip.');
    }
}
$active = $normalize->invoke($profiles, ['name' => 'Current hero', 'deleteInfos_Name' => 'Old hero'], $trinity);
if ($active['name'] !== 'Current hero') {
    throw new RuntimeException('The deleted-name fallback must not replace an active character name.');
}
$unmapped = $normalize->invoke($profiles, ['name' => '', 'deleteInfos_Name' => 'Unmapped'], EmulatorRegistry::for('trinity_forever'));
if ($unmapped['name'] !== '') {
    throw new RuntimeException('Deleted names must use explicit emulator mappings only.');
}

$midnight = new RealmDescriptor(1, 'Midnight', 'trinity_mid', 11);
$wrath = new RealmDescriptor(2, 'Wrath', 'trinity', 2);
foreach ([86 => 1, 91 => 2] as $race => $faction) {
    if (!in_array($race, $midnight->availableRaceIds(), true)
        || in_array($race, $wrath->availableRaceIds(), true)
        || CharacterFaction::forRace($race) !== $faction) {
        throw new RuntimeException('Haranir race availability and factions must be expansion-aware.');
    }
}
foreach (['en', 'de', 'fr', 'es', 'ro'] as $locale) {
    $labels = require $root . '/app/Language/' . $locale . '/WowConstants.php';
    if (($labels['races'][86] ?? '') !== 'Haranir' || ($labels['races'][91] ?? '') !== 'Haranir') {
        throw new RuntimeException('Haranir labels are missing from a supported locale: ' . $locale);
    }
}

$forever = new RealmDescriptor(3, 'Forever', 'trinity_forever', 0);
$foreverDefinition = EmulatorRegistry::for($forever->emulator);
if ($forever->itemDataEdition() !== ItemDataEdition::FOREVER
    || $forever->itemDataEdition() === $wrath->itemDataEdition()
    || $forever->expansion !== 0
    || $foreverDefinition->column('account_access', 'id') !== 'AccountId'
    || $foreverDefinition->column('item_instance_transmog', 'transmogrifyId') !== 'itemModifiedAppearanceAllSpecs'
    || $foreverDefinition->hasQuery('get_item')
    || $foreverDefinition->accountTotp !== null) {
    throw new RuntimeException('Forever must retain its own mapped capabilities and isolated reference-data edition.');
}
$http = (new ReflectionClass(CURLRequest::class))->newInstanceWithoutConstructor();
$client = new WowheadItemDataClient($http, 'https://www.wowhead.com/');
$endpoint = new ReflectionMethod($client, 'endpoint');
foreach ([0 => 'classic', 2 => 'wotlk', 4 => 'mop-classic', ItemDataEdition::FOREVER => 'forever'] as $edition => $path) {
    if ($endpoint->invoke($client, 19019, $edition) !== 'https://www.wowhead.com/' . $path . '/item=19019&xml') {
        throw new RuntimeException('Wowhead edition endpoint is incorrect: ' . $path);
    }
}
if ($client->fetch(1, 12) !== null) {
    throw new RuntimeException('An unsupported item-data edition must remain rejected before HTTP.');
}
$levelup = (string) file_get_contents($root . '/modules/levelup/Controllers/LevelupController.php');
if (!str_contains($levelup, "Events::trigger('levelup.completed', \$principal, \$result)")) {
    throw new RuntimeException('The native post-success Levelup event is missing.');
}
if (HTMLPurifier::VERSION !== '4.19.1') {
    throw new RuntimeException('The bundled HTML Purifier package was not updated.');
}
echo 'Core compatibility contract passed.' . PHP_EOL;
