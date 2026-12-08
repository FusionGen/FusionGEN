<?php

declare(strict_types=1);

$root = __DIR__ . '/..';
$catalog = (string) file_get_contents($root . '/app/FusionGen/Wow/WowCatalog.php');
$services = (string) file_get_contents($root . '/app/Config/Services.php');

foreach (['zone', 'race', 'characterClass', 'WowZones.zones', 'WowConstants.races', 'WowConstants.classes'] as $expected) {
    if (!str_contains($catalog, $expected)) {
        throw new RuntimeException('Native WoW catalogue resolver is incomplete: ' . $expected);
    }
}
if (!str_contains($services, 'function wowCatalog')) {
    throw new RuntimeException('WoW catalogue resolver must be globally available as a CI4 service.');
}
foreach (['en', 'fr', 'es', 'ro'] as $locale) {
    foreach (['Wow.php', 'WowConstants.php', 'WowZones.php', 'WowTooltip.php'] as $file) {
        $source = (string) file_get_contents($root . '/app/Language/' . $locale . '/' . $file);
        if (!str_contains($source, '$lang[') || !str_contains($source, 'return $lang;')) {
            throw new RuntimeException('Native WoW language file is not CI4-compatible: ' . $locale . '/' . $file);
        }
    }

    $constants = require $root . '/app/Language/' . $locale . '/WowConstants.php';
    $tooltip = require $root . '/app/Language/' . $locale . '/WowTooltip.php';
    $zones = require $root . '/app/Language/' . $locale . '/WowZones.php';
    if (!isset($constants['races'][1], $constants['classes'][1], $tooltip['bind'][1], $tooltip['slots'][1], $tooltip['stats'][1], $zones['zones'][1])) {
        throw new RuntimeException('Native WoW catalogue content is incomplete for ' . $locale . '.');
    }
}

echo "WoW catalogue contract passed.\n";
