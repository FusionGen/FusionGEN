<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$sideboxStyles = [
    'sidebox_custom',
    'sidebox_donation_goal',
    'sidebox_info_login',
    'sidebox_language_picker',
    'sidebox_online_players_extended',
    'sidebox_poll',
    'sidebox_status',
    'sidebox_toppvp',
    'sidebox_visitors',
];
foreach ($sideboxStyles as $module) {
    $style = $root . '/modules/' . $module . '/Assets/css/sidebox.css';
    if (!is_file($style) || trim((string) file_get_contents($style)) === '') {
        throw new RuntimeException('Migrated sidebox has no native visual styles: ' . $module);
    }
}

$sideboxScripts = [
    'sidebox_info_login',
    'sidebox_language_picker',
    'sidebox_online_players_extended',
    'sidebox_poll',
    'sidebox_status',
    'sidebox_toppvp',
    'sidebox_visitors',
];
foreach ($sideboxScripts as $module) {
    $script = $root . '/modules/' . $module . '/Assets/js/sidebox.js';
    if (!is_file($script) || trim((string) file_get_contents($script)) === '') {
        throw new RuntimeException('Interactive sidebox has no external JavaScript: ' . $module);
    }
}

$legacyStyles = [
    'armory',
    'auth',
    'changelog',
    'character',
    'donate',
    'guild',
    'item',
    'news',
    'online',
    'profile',
    'pvp_statistics',
    'store',
    'teleport',
    'ucp',
    'vote',
];
foreach ($legacyStyles as $module) {
    $moduleStyles = glob($root . '/modules/' . $module . '/Assets/css/*.css') ?: [];
    $themeStyle = $root . '/themes/default/Assets/css/modules/' . $module . '.css';
    if ($moduleStyles === [] && !is_file($themeStyle)) {
        throw new RuntimeException('Migrated CI3 module has no native or theme CSS counterpart: ' . $module);
    }
}

$moduleOwnedStyles = [
    'armory' => 'css/armory.css',
    'character' => 'css/character.css',
    'online' => 'css/online.css',
    'profile' => 'css/profile.css',
    'pvp_statistics' => 'css/pvp_statistics.css',
];
foreach ($moduleOwnedStyles as $module => $style) {
    $path = $root . '/modules/' . $module . '/Assets/' . $style;
    if (!is_file($path) || trim((string) file_get_contents($path)) === '') {
        throw new RuntimeException('Module-owned public CSS is missing: ' . $module);
    }
}

$scriptCounterparts = [
    'changelog' => ['js/changelog.js', 'js/admin.js'],
    'news' => ['js/news.js', 'js/admin.js'],
    'page' => ['js/admin.js'],
    'pvp_statistics' => ['js/pvp-statistics.js'],
    'register' => ['js/register-captcha.js'],
    'sidebox_poll' => ['js/sidebox.js', 'js/admin.js'],
];
foreach ($scriptCounterparts as $module => $scripts) {
    foreach ($scripts as $script) {
        if (!is_file($root . '/modules/' . $module . '/Assets/' . $script)) {
            throw new RuntimeException('Migrated CI3 interaction has no native JavaScript counterpart: ' . $module . '/' . $script);
        }
    }
}

foreach (glob($root . '/modules/sidebox_*/Views/*.tpl') ?: [] as $template) {
    $contents = (string) file_get_contents($template);
    if (preg_match('/<script(?:\s|>)/i', $contents) === 1 || preg_match('/\son[a-z]+\s*=/i', $contents) === 1) {
        throw new RuntimeException('Sidebox behavior must use CSP-safe external JavaScript: ' . $template);
    }
}

foreach (glob($root . '/modules/*/Assets/js/*.js') ?: [] as $script) {
    $contents = (string) file_get_contents($script);
    foreach (['innerHTML', 'outerHTML', 'insertAdjacentHTML', 'document.write', 'eval(', 'new Function'] as $sink) {
        if (str_contains($contents, $sink)) {
            throw new RuntimeException('Native module JavaScript contains an unsafe HTML/code sink: ' . $script);
        }
    }
}

echo "Legacy asset parity contract passed.\n";
