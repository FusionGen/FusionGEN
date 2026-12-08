<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$moduleTemplates = [
    ...glob($root . '/modules/*/Views/*.tpl') ?: [],
    ...glob($root . '/themes/*/modules/*/*.tpl') ?: [],
];

foreach ($moduleTemplates as $template) {
    $contents = (string) file_get_contents($template);
    if (preg_match('/\sstyle\s*=/i', $contents) === 1) {
        throw new RuntimeException('Module templates must use published stylesheets: ' . $template);
    }
    if (preg_match('/\son[a-z]+\s*=/i', $contents) === 1) {
        throw new RuntimeException('Module templates must use external JavaScript: ' . $template);
    }
    if (preg_match('/<script\b(?![^>]*\bsrc\s*=)[^>]*>/i', $contents) === 1) {
        throw new RuntimeException('Module templates must not contain inline script blocks: ' . $template);
    }

    preg_match_all('/<input\b[^>]*>/is', $contents, $inputs);
    foreach ($inputs[0] ?? [] as $input) {
        if (preg_match('/\btype\s*=/i', $input) !== 1) {
            throw new RuntimeException('Module form input has no explicit type: ' . $template);
        }
    }

    preg_match_all(
        '/<form\b[^>]*\bmethod="post"[^>]*>.*?<\/form>/is',
        $contents,
        $postForms,
    );
    foreach ($postForms[0] ?? [] as $postForm) {
        if (preg_match('/(?:csrfName|csrf_token|csrfHash|csrf_hash)/', $postForm) !== 1) {
            throw new RuntimeException('Module POST form has no CSRF token: ' . $template);
        }
    }

    preg_match_all('/\bpattern="([^"]*)"/i', $contents, $patterns);
    foreach ($patterns[1] ?? [] as $pattern) {
        $unescaped = preg_replace('/\{literal\}.*?\{\/literal\}/', '', $pattern);
        if (is_string($unescaped) && preg_match('/\{\d+(?:,\d*)?\}/', $unescaped) === 1) {
            throw new RuntimeException('Smarty form pattern has an unescaped quantifier: ' . $template);
        }
    }
}

$overrideRoot = $root . '/themes/default/modules';
foreach (glob($overrideRoot . '/*/*.tpl') ?: [] as $override) {
    $relative = str_replace('\\', '/', substr($override, strlen($overrideRoot) + 1));
    $native = $root . '/modules/' . $relative;
    $native = dirname($native) . '/Views/' . basename($native);
    if (!is_file($native)) {
        throw new RuntimeException('Theme override has no native module template: ' . $relative);
    }

    $nativeVariables = templateVariables((string) file_get_contents($native));
    $overrideVariables = templateVariables((string) file_get_contents($override));
    if (array_diff($overrideVariables, $nativeVariables) !== []) {
        throw new RuntimeException('Theme override data contract differs from native template: ' . $relative);
    }
}

$publicModules = [
    'armory',
    'auth',
    'changelog',
    'character',
    'donate',
    'guild',
    'item',
    'news',
    'online',
    'page',
    'profile',
    'pvp_statistics',
    'register',
    'store',
    'teleport',
    'ucp',
    'vote',
];
foreach ($publicModules as $module) {
    $moduleStyles = glob($root . '/modules/' . $module . '/Assets/css/*.css') ?: [];
    $themeStyle = $root . '/themes/default/Assets/css/modules/' . $module . '.css';
    if ($moduleStyles === [] && !is_file($themeStyle)) {
        throw new RuntimeException('Public module has no published visual stylesheet: ' . $module);
    }
}

foreach (glob($overrideRoot . '/*', GLOB_ONLYDIR) ?: [] as $overrideDirectory) {
    $module = basename($overrideDirectory);
    if (!is_file($root . '/themes/default/Assets/css/modules/' . $module . '.css')) {
        throw new RuntimeException('Theme module override has no matching theme stylesheet: ' . $module);
    }
}

$requiredAssets = [
    'modules/sidebox_donation_goal/Assets/css/sidebox.css' => ['progress', '::-webkit-progress-value', '::-moz-progress-bar'],
    'modules/sidebox_online_players_extended/Assets/css/sidebox.css' => ['progress', '--sidebox-faction-bar-height'],
    'modules/sidebox_poll/Assets/css/sidebox.css' => ['.poll_bar', '.poll_bar_fill', 'prefers-reduced-motion'],
    'modules/sidebox_status/Assets/css/sidebox.css' => ['progress', '::-webkit-progress-value', '::-moz-progress-bar'],
    'modules/ucp/Assets/js/overview.js' => ['data-group-color', '/^#[0-9a-f]{6}$/i'],
    'themes/default/Assets/css/core/tooltip.css' => ['.item-tooltip', '.item-tooltip__clear'],
    'themes/default/Assets/css/modules/guild.css' => ['.guild-motd'],
    'themes/default/Assets/css/modules/news.css' => ['.news-comment__content'],
];
foreach ($requiredAssets as $path => $markers) {
    $contents = (string) file_get_contents($root . '/' . $path);
    foreach ($markers as $marker) {
        if (!str_contains($contents, $marker)) {
            throw new RuntimeException('Required published presentation asset is incomplete: ' . $path);
        }
    }
}

foreach ([
    'themes/default/Assets/css/global/general.css',
    'themes/default/Assets/css/parts/sidebox_menu.css',
] as $style) {
    $contents = (string) file_get_contents($root . '/' . $style);
    foreach (['Font Awesome', '--fa-font', '\\f054', '\\f105'] as $missingDependency) {
        if (str_contains($contents, $missingDependency)) {
            throw new RuntimeException('Theme stylesheet references an unavailable icon font: ' . $style);
        }
    }
}

echo "Public template asset contract passed.\n";

/** @return list<string> */
function templateVariables(string $template): array
{
    preg_match_all('/\$([A-Za-z_][A-Za-z0-9_]*)/', $template, $matches);
    $variables = array_values(array_unique($matches[1] ?? []));
    sort($variables);

    return $variables;
}
