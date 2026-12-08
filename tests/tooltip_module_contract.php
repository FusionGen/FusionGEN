<?php

declare(strict_types=1);

use FusionGen\Rendering\SmartyRenderer;
use FusionGen\Realms\RealmDescriptor;
use Modules\Tooltip\Infrastructure\TooltipPresenter;

if (!defined('WRITEPATH')) {
    define('WRITEPATH', sys_get_temp_dir() . DIRECTORY_SEPARATOR);
}

if (!function_exists('lang')) {
    function lang(string $key, array $arguments = []): string|array
    {
        if ($key === 'WowConstants.classes') {
            return [
                1 => 'Warrior',
                6 => 'Death Knight',
                10 => 'Monk',
                12 => 'Demon Hunter',
                13 => 'Evoker',
            ];
        }

        return $arguments === [] ? $key : vsprintf($key, $arguments);
    }
}

require __DIR__ . '/../vendor/smarty/smarty/libs/Smarty.class.php';
require __DIR__ . '/../app/FusionGen/Localization/LanguagePhrase.php';
require __DIR__ . '/../app/FusionGen/Rendering/FusionGenSmartySecurity.php';
require __DIR__ . '/../app/FusionGen/Rendering/SmartyRenderer.php';

$root = __DIR__ . '/..';
$module = $root . '/modules/tooltip';
$manifest = json_decode((string) file_get_contents($module . '/manifest.json'), true, 512, JSON_THROW_ON_ERROR);
$controller = (string) file_get_contents($module . '/Controllers/TooltipController.php');
$routes = (string) file_get_contents($module . '/Config/Routes.php');
$presenter = (string) file_get_contents($module . '/Infrastructure/TooltipPresenter.php');
$world = (string) file_get_contents($root . '/app/FusionGen/Realms/RealmWorldDatabase.php');
$items = (string) file_get_contents($root . '/app/FusionGen/Realms/RealmItemTemplateReader.php');
$spells = (string) file_get_contents($root . '/app/FusionGen/Wow/SpellTextReader.php');
$realmDescriptor = (string) file_get_contents($root . '/app/FusionGen/Realms/RealmDescriptor.php');
$template = (string) file_get_contents($module . '/Views/tooltip.tpl');

if (($manifest['name'] ?? null) !== 'Tooltip.manifestName') {
    throw new RuntimeException('Tooltip must be a native module package.');
}
if (($manifest['permissions']['view']['default'] ?? null) !== true || !str_contains($routes, 'permission:tooltip.view')) {
    throw new RuntimeException('Tooltip access must remain controlled by its manifest permission.');
}
foreach (["'tooltip/(:num)/(:num)'", 'TooltipController::index'] as $expected) {
    if (!str_contains($routes, $expected)) {
        throw new RuntimeException('Tooltip route is missing: ' . $expected);
    }
}
foreach (['TooltipPresenter', "module_service('tooltip', 'presenter')", 'smartyRenderer', 'item_tooltip_'] as $expected) {
    if (!str_contains($controller, $expected)) {
        throw new RuntimeException('Tooltip controller lost native functionality: ' . $expected);
    }
}
foreach ([
    'WowTooltip.bind',
    'WowTooltip.stats',
    'WowConstants.classes',
    'availableClassIds()',
    'allowedClasses',
    'spellText->texts',
    'socketColor_',
] as $expected) {
    if (!str_contains($presenter, $expected)) {
        throw new RuntimeException('Tooltip presenter must retain localized item semantics: ' . $expected);
    }
}
foreach (['world_database', 'override_hostname_world', 'override_username_world', 'override_password_world'] as $expected) {
    if (!str_contains($world, $expected)) {
        throw new RuntimeException('World database reader must retain realm-owned connection configuration.');
    }
}
foreach (['EmulatorRegistry::for', "\$definition->table('item_template')", "\$definition->column('item_template', 'entry')"] as $expected) {
    if (!str_contains($items, $expected)) {
        throw new RuntimeException('Item reader must resolve a Core-owned item query.');
    }
}
foreach ([
    'spelltext_en',
    "whereIn('spellId', \$spellIds)",
    "select('*')",
    'private array $memory = [];',
    '$result === false',
    'without blocking the item tooltip',
] as $expected) {
    if (!str_contains($spells, $expected)) {
        throw new RuntimeException('Tooltip spell-text resilience or batching is incomplete: ' . $expected);
    }
}
if (!str_contains($realmDescriptor, 'EXPANSION_CLASS_IDS') || !str_contains($template, 'color-c{$class.id}')) {
    throw new RuntimeException('Tooltip class restrictions are not expansion-aware or class-colored.');
}
foreach (['ITEM_TOOLTIP_CACHE_VERSION', '$realm->cacheIdentity()', 'character_profile_v3_'] as $expected) {
    if (!str_contains($controller, $expected)) {
        throw new RuntimeException('Tooltip caches are not isolated by emulator and expansion: ' . $expected);
    }
}
if (!str_contains($spells, 'whereIn(')) {
    throw new RuntimeException('Tooltip spell descriptions must use the existing CMS spell-text catalogue.');
}
foreach (['MX_Controller', 'get_instance()', 'application/modules'] as $forbidden) {
    if (str_contains($controller . $presenter . $world . $items, $forbidden)) {
        throw new RuntimeException('Tooltip must not retain CI3 runtime dependencies: ' . $forbidden);
    }
}
foreach (['en', 'fr', 'es', 'ro', 'de'] as $locale) {
    $language = (string) file_get_contents($module . '/Language/' . $locale . '/Tooltip.php');
    if (
        !str_contains($language, '$lang[')
        || !str_contains($language, "\$lang['classes']")
        || !str_contains($language, 'return $lang;')
    ) {
        throw new RuntimeException('Tooltip requires $lang-style translations for ' . $locale . '.');
    }
}

require_once $root . '/app/FusionGen/Realms/RealmDescriptor.php';
require_once $module . '/Infrastructure/TooltipPresenter.php';
$runtimePresenter = (new ReflectionClass(TooltipPresenter::class))->newInstanceWithoutConstructor();
$allowedClasses = new ReflectionMethod($runtimePresenter, 'allowedClasses');
$warriorAndMonk = (1 << 0) | (1 << 9);
$wrathClasses = $allowedClasses->invoke(
    $runtimePresenter,
    ['AllowableClass' => $warriorAndMonk],
    new RealmDescriptor(1, 'Wrath', 'trinity', 2),
);
if ($wrathClasses !== [['id' => 1, 'name' => 'Warrior']]) {
    throw new RuntimeException('Tooltip class masks must exclude classes unavailable in the realm expansion.');
}
$evokerClasses = $allowedClasses->invoke(
    $runtimePresenter,
    ['AllowableClass' => 1 << 12],
    new RealmDescriptor(2, 'Dragonflight', 'trinity_df', 9),
);
if ($evokerClasses !== [['id' => 13, 'name' => 'Evoker']]) {
    throw new RuntimeException('Tooltip class masks must include expansion-available classes.');
}

$compile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fusiongen-tooltip-' . bin2hex(random_bytes(8));
try {
    $output = (new SmartyRenderer($compile))->render($module . '/Views', 'tooltip.tpl', [
        'text' => array_fill_keys(['unique_equipped', 'armor', 'damage', 'speed', 'dps', 'holy', 'nature', 'fire', 'frost', 'shadow', 'arcane', 'durability', 'requires_level', 'classes', 'item_level', 'meta', 'red', 'yellow', 'blue', 'restores', 'increases', 'by', 'unknown_effect'], 'Text'),
        'iconUrl' => '/test-icon.jpg',
        'item' => [
            'name' => 'Safe <item>', 'quality' => 4, 'bind' => 'Bind',
            'transmog' => null, 'heroic' => false, 'accountBound' => false,
            'uniqueEquipped' => false, 'uniqueCount' => 0,
            'slot' => 'Head', 'type' => 'Plate', 'durability' => 1,
            'armor' => 1, 'required' => 1, 'requiredSpell' => 0,
            'allowedClasses' => [['id' => 1, 'name' => 'Warrior'], ['id' => 6, 'name' => 'Death Knight']],
            'allowedRaces' => [], 'level' => 1,
            'damages' => [['minimum' => 1, 'maximum' => 2, 'type' => 'Fire']],
            'speed' => '2.00', 'dps' => 1,
            'resistances' => [['value' => 1, 'label' => 'Fire']],
            'sockets' => [['class' => 'socket-red q0', 'color' => 2, 'label' => 'Red']],
            'socketBonus' => 0, 'stackSize' => 1, 'containerSlots' => 0, 'duration' => 0,
            'attributes' => [['kind' => 'regular', 'value' => 2, 'label' => 'Strength']],
            'spells' => [['id' => 1, 'trigger' => 'Use: ', 'text' => 'Effect']],
            'wowheadBaseUrl' => 'https://www.wowhead.com', 'remoteDescription' => '', 'description' => '',
        ],
    ]);
    if (
        !str_contains($output, 'Safe &lt;item&gt;')
        || !str_contains($output, 'wowhead.com/spell=1')
        || !str_contains($output, 'class="color-c1"')
        || !str_contains($output, 'Death Knight')
    ) {
        throw new RuntimeException('Tooltip Smarty view must render escaped item content.');
    }
} finally {
    foreach (glob($compile . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
        unlink($file);
    }
    if (is_dir($compile)) {
        rmdir($compile);
    }
}

echo "Tooltip module contract passed.\n";
