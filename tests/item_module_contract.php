<?php

declare(strict_types=1);

use FusionGen\Rendering\SmartyRenderer;

if (!defined('WRITEPATH')) {
    define('WRITEPATH', sys_get_temp_dir() . DIRECTORY_SEPARATOR);
}

if (!function_exists('lang')) {
    function lang(string $key, array $arguments = []): string
    {
        return $arguments === [] ? $key : vsprintf($key, $arguments);
    }
}

require __DIR__ . '/../vendor/smarty/smarty/libs/Smarty.class.php';
require __DIR__ . '/../app/FusionGen/Localization/LanguagePhrase.php';
require __DIR__ . '/../app/FusionGen/Rendering/FusionGenSmartySecurity.php';
require __DIR__ . '/../app/FusionGen/Rendering/SmartyRenderer.php';

$root = __DIR__ . '/..';
$itemModule = $root . '/modules/item';
$iconModule = $root . '/modules/icon';
$itemManifest = json_decode((string) file_get_contents($itemModule . '/manifest.json'), true, 512, JSON_THROW_ON_ERROR);
$iconManifest = json_decode((string) file_get_contents($iconModule . '/manifest.json'), true, 512, JSON_THROW_ON_ERROR);
$itemController = (string) file_get_contents($itemModule . '/Controllers/ItemController.php');
$iconController = (string) file_get_contents($iconModule . '/Controllers/IconController.php');
$itemRoutes = (string) file_get_contents($itemModule . '/Config/Routes.php');
$iconRoutes = (string) file_get_contents($iconModule . '/Config/Routes.php');
$iconResolver = (string) file_get_contents($root . '/app/FusionGen/Wow/ItemIconResolver.php');
$itemRepository = (string) file_get_contents($root . '/app/FusionGen/Wow/CmsItemTemplateRepository.php');
$itemClient = (string) file_get_contents($root . '/app/FusionGen/Wow/WowheadItemDataClient.php');
$reader = (string) file_get_contents($root . '/app/FusionGen/Realms/RealmItemTemplateReader.php');
$theme = (string) file_get_contents($root . '/app/FusionGen/Themes/ThemePageRenderer.php');
$css = (string) file_get_contents($itemModule . '/Assets/css/item.css');
$javascript = (string) file_get_contents($itemModule . '/Assets/js/item.js');

if (($itemManifest['name'] ?? null) !== 'Item.manifestName' || ($iconManifest['name'] ?? null) !== 'Icon.manifestName') {
    throw new RuntimeException('Item and icon packages must retain their native manifests.');
}
if (($itemManifest['permissions']['view']['default'] ?? null) !== true || ($iconManifest['permissions']['view']['default'] ?? null) !== true) {
    throw new RuntimeException('Item and icon public access must remain controlled by manifest permissions.');
}
foreach (['permission:item.view', 'permission:icon.view'] as $permissionFilter) {
    if (!str_contains($itemRoutes . $iconRoutes, $permissionFilter)) {
        throw new RuntimeException('Item or icon route lacks its permission filter: ' . $permissionFilter);
    }
}
foreach (["'item/(:num)/(:num)'", 'ItemController::show', "'icon/get/(:num)/(:num)'", 'IconController::get'] as $expected) {
    if (!str_contains($itemRoutes . $iconRoutes, $expected)) {
        throw new RuntimeException('Native item or icon route is missing: ' . $expected);
    }
}
foreach (['realmItemTemplateReader', 'itemIconResolver', 'themePageRenderer', 'tooltip/'] as $expected) {
    if (!str_contains($itemController, $expected)) {
        throw new RuntimeException('Native item controller lost required behavior: ' . $expected);
    }
}
foreach (['item_icons', 'www.wowhead.com', 'simplexml_load_string', 'display_iconname_', 'inv_misc_questionmark'] as $expected) {
    if (!str_contains($iconResolver . $itemRepository . $itemClient, $expected)) {
        throw new RuntimeException('Native icon resolver must retain the FusionGen cache/database/Wowhead sequence.');
    }
}
foreach ([
    'items_item_v4_',
    'FOUND_TTL',
    'private array $memory = [];',
    '$realm->cacheIdentity()',
    '__missing__',
    'expansion > 4',
    'modernItem',
    'worldItem',
] as $expected) {
    if (!str_contains($reader, $expected)) {
        throw new RuntimeException('Native item templates must retain the established CMS cache behavior.');
    }
}
if (!str_contains($theme, 'styleUrls') || !str_contains($css, '../images/item_frame.png') || !is_file($itemModule . '/Assets/images/item_frame.png')) {
    throw new RuntimeException('Item module assets must be published through the native package asset pipeline.');
}
foreach (['fetch(', 'DOMParser', 'replaceChildren'] as $expected) {
    if (!str_contains($javascript, $expected)) {
        throw new RuntimeException('Item AJAX asset is incomplete: ' . $expected);
    }
}
if (str_contains($javascript, 'innerHTML')) {
    throw new RuntimeException('Item AJAX asset must not use an unsafe HTML assignment sink.');
}
foreach (['MX_Controller', 'get_instance()', 'application/modules'] as $forbidden) {
    if (str_contains($itemController . $iconController . $iconResolver . $itemRepository . $itemClient, $forbidden)) {
        throw new RuntimeException('Item and icon modules must not retain CI3 runtime dependencies: ' . $forbidden);
    }
}
foreach (['en', 'fr', 'es', 'ro'] as $locale) {
    $language = (string) file_get_contents($itemModule . '/Language/' . $locale . '/Item.php');
    if (!str_contains($language, '$lang[') || !str_contains($language, 'return $lang;')) {
        throw new RuntimeException('Item module requires $lang-style translations for ' . $locale . '.');
    }
}

$compile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fusiongen-item-' . bin2hex(random_bytes(8));
try {
    $output = (new SmartyRenderer($compile))->render($itemModule . '/Views', 'item.tpl', [
        'iconUrl' => 'https://icons.wowdb.com/retail/large/test.jpg',
        'tooltipUrl' => '/tooltip/1/1',
        'text' => ['loading' => 'Loading…'],
    ]);
    if (!str_contains($output, 'data-tooltip-url="/tooltip/1/1"') || !str_contains($output, 'Loading…')) {
        throw new RuntimeException('Item Smarty view did not render the native tooltip request.');
    }
} finally {
    foreach (glob($compile . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
        unlink($file);
    }
    if (is_dir($compile)) {
        rmdir($compile);
    }
}

echo "Item module contract passed.\n";
