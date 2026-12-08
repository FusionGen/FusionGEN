<?php

declare(strict_types=1);

use FusionGen\Localization\JsonTranslations;

require dirname(__DIR__) . '/vendor/autoload.php';

$canonical = JsonTranslations::encode([
    'en' => 'Hello',
    'de' => 'Hallo',
]);
if (
    JsonTranslations::value($canonical, 'de') !== 'Hallo'
    || JsonTranslations::value($canonical, 'fr') !== 'Hello'
    || JsonTranslations::value('{"english":"Legacy","german":"Alt"}', 'de') !== 'Alt'
    || JsonTranslations::value('Plain text', 'ro') !== 'Plain text'
) {
    throw new RuntimeException('Shared JSON translation fallback is invalid.');
}

$root = dirname(__DIR__);
$schema = (string) file_get_contents($root . '/install/SQL/database.sql');
foreach ([
    'CREATE TABLE `fg_admin_pins`',
    'CREATE TABLE `fg_admin_pin_attempts`',
    '`headline` text',
    '{"en":"Server status"}',
    '{"en":"Test group"}',
    '`answer` text',
    '`question` text',
] as $expected) {
    if (!str_contains($schema, $expected)) {
        throw new RuntimeException('Fresh-install content schema is incomplete: ' . $expected);
    }
}
if (str_contains($schema, '`headline_en`')) {
    throw new RuntimeException('Fresh installs must not create fixed news-language columns.');
}

$migration = (string) file_get_contents(
    $root . '/app/Database/Migrations/2026-09-05-000001_NormalizeContentTranslations.php',
);
foreach ([
    'sideboxes_custom',
    'sideboxes_poll_answers',
    'sideboxes_poll_questions',
    'teleport_locations',
    'store_groups',
    'store_items',
] as $table) {
    if (!str_contains($migration, "'" . $table . "'")) {
        throw new RuntimeException('Content translation migration misses table: ' . $table);
    }
}

$tooltipRoutes = (string) file_get_contents($root . '/modules/tooltip/Config/Routes.php');
$tooltipScript = (string) file_get_contents($root . '/themes/default/Assets/js/tooltip.js');
$themeStyles = (string) file_get_contents($root . '/themes/default/Assets/css/global/general.css');
if (
    !str_contains($tooltipRoutes, "'character-tooltip/(:num)/(:segment)'")
    || !str_contains($tooltipScript, 'itemTooltipUrl')
    || !str_contains($tooltipScript, 'character-tooltip')
    || !str_contains($tooltipScript, 'characterTooltipUrl')
    || !str_contains($themeStyles, '.color-c1')
    || !str_contains($themeStyles, '.color-c13')
) {
    throw new RuntimeException('Global tooltip or character class-color integration is incomplete.');
}

echo 'Content translation contract passed.' . PHP_EOL;
