<?php

declare(strict_types=1);

require __DIR__ . '/../app/FusionGen/Themes/ThemePageRenderer.php';

use FusionGen\Themes\ThemePageRenderer;

$renderer = (new ReflectionClass(ThemePageRenderer::class))->newInstanceWithoutConstructor();
$moduleAsset = new ReflectionMethod(ThemePageRenderer::class, 'themeModuleAsset');
$moduleScripts = new ReflectionMethod(ThemePageRenderer::class, 'themeModuleScripts');
$configuredAssets = new ReflectionMethod(ThemePageRenderer::class, 'configuredThemeAssets');
$root = sys_get_temp_dir() . '/fg-theme-module-' . bin2hex(random_bytes(8));
try {
    mkdir($root . '/modules/news/Assets/js', 0700, true);
    mkdir($root . '/modules/news/Assets/css', 0700, true);
    mkdir($root . '/Assets/css', 0700, true);
    file_put_contents($root . '/modules/news/Assets/js/news.js', '// fixture');
    file_put_contents($root . '/modules/news/Assets/css/news.css', '/* fixture */');
    file_put_contents($root . '/Assets/css/custom.css', '/* fixture */');
    $theme = ['slug' => 'fixture', 'path' => $root];
    if ($moduleAsset->invoke($renderer, $root, 'news', 'js/news.js') !== 'modules/news/js/news.js'
        || $moduleAsset->invoke($renderer, $root, '../news', 'js/news.js') !== null
        || $moduleAsset->invoke($renderer, $root, 'news', '../escape.js') !== null) {
        throw new RuntimeException('Theme module source resolution or path validation failed.');
    }
    $native = ['/assets/modules/news/js/news.js', '/assets/modules/news/js/other.js'];
    $urls = ['modules/news/js/news.js' => '/assets/themes/fixture/modules/news/js/news.js'];
    $actual = $moduleScripts->invoke($renderer, $theme, 'news', ['js/news.js', 'js/other.js'], $urls, $native);
    if ($actual !== [$urls['modules/news/js/news.js'], $native[1]]
        || $moduleScripts->invoke($renderer, $theme, 'news', ['js/news.js'], [], [$native[0]]) !== [$native[0]]) {
        throw new RuntimeException('Theme scripts must override only their matching module script and preserve native fallbacks.');
    }
    $configured = $configuredAssets->invoke($renderer, $root, ['required_assets' => [
        'css/custom.css', 'modules/news/css/news.css', '../escape.js',
        'https://example.invalid/remote.js', 'css/missing.css', 'css/custom.css',
    ]]);
    if ($configured !== ['css/custom.css', 'modules/news/css/news.css']) {
        throw new RuntimeException('Configured theme assets must be local, existing, validated and deduplicated.');
    }
    echo "Theme module asset resolution passed: overrides, native fallback and safe configured paths.\n";
} finally {
    foreach (['modules/news/Assets/js/news.js', 'modules/news/Assets/css/news.css', 'Assets/css/custom.css'] as $file) {
        if (is_file($root . '/' . $file)) unlink($root . '/' . $file);
    }
    foreach (['modules/news/Assets/js', 'modules/news/Assets/css', 'modules/news/Assets', 'modules/news', 'modules', 'Assets/css', 'Assets', ''] as $directory) {
        if (is_dir($root . '/' . $directory)) rmdir($root . '/' . $directory);
    }
}
