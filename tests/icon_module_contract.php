<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$module = $root . '/modules/icon';
require $root . '/vendor/autoload.php';
require $module . '/Controllers/IconController.php';

$manifest = json_decode(
    (string) file_get_contents($module . '/manifest.json'),
    true,
    512,
    JSON_THROW_ON_ERROR,
);
$controllerSource = (string) file_get_contents($module . '/Controllers/IconController.php');
$routes = (string) file_get_contents($module . '/Config/Routes.php');
$resolver = (string) file_get_contents($root . '/app/FusionGen/Wow/ItemIconResolver.php');
$repository = (string) file_get_contents($root . '/app/FusionGen/Wow/CmsItemTemplateRepository.php');
$client = (string) file_get_contents($root . '/app/FusionGen/Wow/WowheadItemDataClient.php');

if (
    ($manifest['name'] ?? null) !== 'Icon.manifestName'
    || ($manifest['permissions']['view']['default'] ?? null) !== true
) {
    throw new RuntimeException('Icon must remain a public permission-controlled native module.');
}
if (array_key_exists('configuration', $manifest) || array_key_exists('config', $manifest)) {
    throw new RuntimeException('Icon configuration must not be stored in manifest.json.');
}
foreach ([
    "'icon/get/(:num)/(:num)'",
    'IconController::get/$1/$2',
    'permission:icon.view',
] as $expected) {
    if (!str_contains($routes, $expected)) {
        throw new RuntimeException('Icon route contract is incomplete: ' . $expected);
    }
}
foreach ([
    'RealmRegistry',
    'realms->find($realm)',
    'positiveInteger',
    '4_294_967_295',
    'emptyResponse(404)',
    "'Cache-Control', 'public, max-age=300'",
    "'X-Content-Type-Options', 'nosniff'",
] as $expected) {
    if (!str_contains($controllerSource, $expected)) {
        throw new RuntimeException('Icon controller contract is incomplete: ' . $expected);
    }
}
foreach ([
    'items_display_iconname_v2_',
    'item_icons',
    'remoteItems->fetch',
    "MISSING = '__missing__'",
    'MISSING_TTL = 300',
    "FALLBACK_ICON = 'inv_misc_questionmark'",
] as $expected) {
    if (!str_contains($resolver . $repository, $expected)) {
        throw new RuntimeException('Icon resolution contract is incomplete: ' . $expected);
    }
}
foreach (['LIBXML_NONET', "'verify' => true", "'allow_redirects' => false"] as $expected) {
    if (!str_contains($client, $expected)) {
        throw new RuntimeException('Icon remote fallback is not sufficiently constrained: ' . $expected);
    }
}
foreach (['MX_Controller', 'get_instance()', '$_GET', '$_POST', 'curl_init('] as $legacy) {
    if (str_contains($controllerSource . $resolver . $repository . $client, $legacy)) {
        throw new RuntimeException('Icon retains forbidden legacy behavior: ' . $legacy);
    }
}
if (is_dir($root . '/application/modules/icon')) {
    throw new RuntimeException('The legacy Icon module must be removed after migration.');
}

$controller = (new ReflectionClass(Modules\Icon\Controllers\IconController::class))
    ->newInstanceWithoutConstructor();
$positiveInteger = new ReflectionMethod($controller, 'positiveInteger');
foreach ([
    '1' => 1,
    '4294967295' => 4_294_967_295,
    '0' => null,
    '4294967296' => null,
    '999999999999999999999999' => null,
    '1e2' => null,
] as $input => $expected) {
    if ($positiveInteger->invoke($controller, (string) $input) !== $expected) {
        throw new RuntimeException('Icon accepted an unsafe numeric route value: ' . $input);
    }
}

echo 'Icon module contract passed.' . PHP_EOL;
