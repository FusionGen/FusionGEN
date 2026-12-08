<?php

declare(strict_types=1);
use FusionGen\Rendering\SmartyRenderer;

if (!defined('WRITEPATH')) {
    define('WRITEPATH', sys_get_temp_dir() . DIRECTORY_SEPARATOR);
}

if (!function_exists('lang')) {
    function lang(string $key, array $arguments = []): string
    {
        return $key;
    }
}
require __DIR__ . '/../vendor/smarty/smarty/libs/Smarty.class.php';
require __DIR__ . '/../app/FusionGen/Localization/LanguagePhrase.php';
require __DIR__ . '/../app/FusionGen/Rendering/FusionGenSmartySecurity.php';
require __DIR__ . '/../app/FusionGen/Rendering/SmartyRenderer.php';
$root = __DIR__.'/..';
$module = $root.'/modules/character';
$manifest = json_decode((string)file_get_contents($module.'/manifest.json'), true, 512, JSON_THROW_ON_ERROR);
$controller = (string)file_get_contents($module.'/Controllers/CharacterController.php');
$routes = (string)file_get_contents($module.'/Config/Routes.php');
if (($manifest['permissions']['view']['default'] ?? null) !== true || !str_contains($routes, 'permission:character.view')) {
    throw new RuntimeException('Character permission contract is missing.');
}
foreach (['realmCharacterProfileReader','wowCatalog','itemIconResolver','themePageRenderer',"'armory'", "syncEnabled('armory')"] as $expected) {
    if (!str_contains($controller, $expected)) {
        throw new RuntimeException('Character native dependency missing: '.$expected);
    }
}
foreach (['character_profile_v5_', '$realm->cacheIdentity()'] as $expected) {
    if (!str_contains($controller, $expected)) {
        throw new RuntimeException('Character profile caching is not emulator-aware: ' . $expected);
    }
}
foreach (["service('errorPageRenderer')", "lang('Error.buttonHome')", "setStatusCode(\$status)"] as $expected) {
    if (!str_contains($controller, $expected)) {
        throw new RuntimeException('Character error page integration missing: ' . $expected);
    }
}
foreach (['MX_Controller','get_instance()','application/modules','application/assets'] as $legacy) {
    if (str_contains($controller, $legacy)) {
        throw new RuntimeException('Character controller retains CI3 dependency: '.$legacy);
    }
}
foreach (['en','fr','es','ro'] as $locale) {
    $language = (string)file_get_contents($module.'/Language/'.$locale.'/Character.php');
    if (!str_contains($language, 'return $lang;') || !str_contains($language, "['equipment']")) {
        throw new RuntimeException('Character translations incomplete: '.$locale);
    }
}
$compile = sys_get_temp_dir().DIRECTORY_SEPARATOR.'fusiongen-character-'.bin2hex(random_bytes(8));
$slots = ['head', 'neck', 'shoulders', 'body', 'chest', 'waist', 'legs', 'feet', 'wrists', 'hands', 'finger1', 'finger2', 'trinket1', 'trinket2', 'back', 'mainhand', 'offhand', 'ranged', 'tabard'];
$items = array_fill_keys($slots, ['url' => '', 'icon' => '/empty.gif', 'tooltipUrl' => '', 'equipped' => false, 'transmogrified' => false]);
$items['head'] = ['url' => '/item/1/1', 'icon' => '/head.gif', 'tooltipUrl' => '/tooltip/1/1', 'equipped' => true, 'transmogrified' => false];
try {
    $text = array_fill_keys(['attributes','pvp','str','agi','sta','int','spirit','armor','block','dodge','parry','crit','ranged_crit','spell_crit','ap','sp','res','kills','honor','arena','unknown','equipment','health','power','zone'], 'Text');
    $text['honor'] = 'Honor points';
    $text['arena'] = 'Arena points';
    $output = (new SmartyRenderer($compile))->render($module.'/Views', 'show.tpl', ['text' => $text,'character' => ['name' => 'Player','level' => 60,'race' => 'Human','class' => 'Warrior','classId' => 1,'tooltipUrl' => '/character-tooltip/1/1','zone' => 'Unknown location','face' => '','guild' => null,'realm' => 'Realm','stats' => ['strength' => null],'attributes' => [['label' => 'Strength', 'value' => 'Unknown']],'pvp' => ['kills' => 1945,'honor' => 236,'arena' => null,'showHonor' => false,'showArena' => false]],'items' => $items]);
    if (
        !str_contains($output, 'Human')
        || !str_contains($output, '/item/1/1')
        || !str_contains($output, 'color-c1')
        || !str_contains($output, 'data-character-tooltip-url="/character-tooltip/1/1"')
        || !str_contains($output, '>1945<')
        || str_contains($output, 'Honor points')
        || str_contains($output, 'Arena points')
    ) {
        throw new RuntimeException('Character Smarty view did not render native profile data.');
    }
} finally {
    foreach (glob($compile.DIRECTORY_SEPARATOR.'*') ?: [] as $file) {
        unlink($file);
    }if (is_dir($compile)) {
        rmdir($compile);
    }
} echo "Character module contract passed.\n";
