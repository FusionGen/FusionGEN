<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$module = $root . '/modules/sidebox_custom';
$reader = (string) file_get_contents($module . '/Infrastructure/CustomContentReader.php');
$sanitizer = (string) file_get_contents($root . '/app/FusionGen/Security/CmsHtmlSanitizer.php');
$provider = (string) file_get_contents($module . '/Sidebox.php');
$controller = (string) file_get_contents($module . '/Controllers/SideboxCustomController.php');
$template = (string) file_get_contents($module . '/Views/sidebox.tpl');
$script = (string) file_get_contents($module . '/Assets/js/sidebox.js');

foreach (['sideboxes_custom', 'sidebox_id', 'JsonTranslations::value'] as $expected) {
    if (!str_contains($reader, $expected)) {
        throw new RuntimeException('Custom content reader is incomplete: ' . $expected);
    }
}
foreach (['CacheInterface', 'CACHE_KEY', 'cache->get(', 'cache->save(', "service('fusionDataCache')"] as $expected) {
    if (!str_contains($reader . $provider, $expected)) {
        throw new RuntimeException('Custom sidebox content cache is incomplete: ' . $expected);
    }
}
foreach (['HTMLPurifier', 'purify(', 'ALLOWED_HTML', 'URI.AllowedSchemes'] as $expected) {
    if (!str_contains($sanitizer, $expected)) {
        throw new RuntimeException('Custom content sanitizer is incomplete: ' . $expected);
    }
}
foreach (['implements SideboxProvider', 'sanitize(', "site_url('sidebox_custom/content')"] as $expected) {
    if (!str_contains($provider, $expected)) {
        throw new RuntimeException('Custom sidebox provider is incomplete: ' . $expected);
    }
}
foreach (['implements AutoRouteController', 'validateData(', 'getLocale()', 'canViewPlacement(', 'no-store'] as $expected) {
    if (!str_contains($controller, $expected)) {
        throw new RuntimeException('Custom sidebox endpoint is incomplete: ' . $expected);
    }
}
foreach (['data-sidebox-custom', 'data-content-url'] as $expected) {
    if (!str_contains($template, $expected)) {
        throw new RuntimeException('Custom sidebox shell is incomplete: ' . $expected);
    }
}
foreach (['fetch(', 'DOMParser', 'replaceChildren'] as $expected) {
    if (!str_contains($script, $expected)) {
        throw new RuntimeException('Custom sidebox loader is incomplete: ' . $expected);
    }
}
foreach (['innerHTML', 'insertAdjacentHTML', 'eval('] as $forbidden) {
    if (str_contains($script, $forbidden)) {
        throw new RuntimeException('Custom sidebox loader contains an unsafe sink: ' . $forbidden);
    }
}
foreach ([
    '/application/modules/sidebox_custom/controllers/Custom.php',
    '/application/modules/sidebox_custom/models/Custom_model.php',
    '/application/modules/sidebox_custom/manifest.json',
] as $legacy) {
    if (file_exists($root . $legacy)) {
        throw new RuntimeException('Legacy custom sidebox file remains: ' . $legacy);
    }
}

echo "Custom sidebox contract passed.\n";
