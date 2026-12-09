<?php

declare(strict_types=1);

use FusionGen\Assets\AssetMinifier;
use FusionGen\Rendering\MinifyTemplatePlugin;
use FusionGen\Rendering\SmartyRenderer;

require __DIR__ . '/../vendor/autoload.php';
defined('WRITEPATH') || define('WRITEPATH', sys_get_temp_dir() . DIRECTORY_SEPARATOR);
$temporary = sys_get_temp_dir() . '/fg-minify-test-' . bin2hex(random_bytes(6));
$public = $temporary . '/public';
$source = $public . '/assets/themes/fixture';
mkdir($source . '/css', 0755, true);
mkdir($source . '/js', 0755, true);
mkdir($temporary . '/views', 0755, true);
$base = 'https://cms.example.test/cms';
$cdn = 'https://cdn.example.test/static';
$prefix = $base . '/assets/themes/fixture/';
$assert = static function (bool $valid, string $message): void {
    if (!$valid) throw new RuntimeException($message);
};
$read = static function (string $url) use ($public, $cdn): string {
    return (string) file_get_contents($public . substr($url, strlen($cdn)));
};
$export = getopt('', ['export-js:']);
try {
    file_put_contents($source . '/css/imported.css', '.imported { margin: 0px 0px; }');
    file_put_contents($source . '/css/main.css', '/*! Keep this license */' . "\n"
        . '@import url("./imported.css") screen;' . "\n"
        . '.test { background: url(../images/test.png); --label: "a   b"; width: calc(100% - 2px); padding: 0px 0px; }');
    file_put_contents($source . '/css/other.css', '.other { color: #aabbcc; margin: 0px; }');
    file_put_contents($source . '/css/third.css', '.third { padding: 0px; }');
    file_put_contents($source . '/js/first.js', '/*! Keep JS license */' . "\n"
        . 'globalThis.minifyTestResult = ["first"]; // remove comment' . "\n");
    file_put_contents($source . '/js/second.js', 'const pattern = /a+\\/b/;' . "\n"
        . 'const literal = `x${2}y`; const optional = {count:3}?.count ?? 0;' . "\n"
        . 'globalThis.minifyTestResult.push("second", pattern.test("aa/b"), literal, optional);');
    $cssOriginal = file_get_contents($source . '/css/main.css');
    $minifier = new AssetMinifier($public, $base, $cdn, true, true);
    $cssUrl = $minifier->url($prefix . 'css/main.css?v=original');
    $assert(str_starts_with($cssUrl, $cdn . '/assets/themes/fixture/css/fgmin-'), 'Minified CSS must retain its directory on the CDN.');
    $css = $read($cssUrl);
    $assert(str_contains($css, 'Keep this license') && str_contains($css, 'a   b'), 'CSS license or string whitespace was damaged.');
    $assert(str_contains($css, '../images/test.png') && str_contains($css, 'calc(100% - 2px)'), 'CSS URL or calc semantics changed.');
    $assert(str_contains($css, $cdn . '/assets/themes/fixture/css/fgmin-') && str_contains($css, 'screen'), 'Local imported CSS must be minified without losing media conditions.');
    $assert(file_get_contents($source . '/css/main.css') === $cssOriginal, 'Source CSS was changed.');
    $cachePath = $public . substr($cssUrl, strlen($cdn));
    touch($cachePath, time() - 600);
    clearstatcache(true, $cachePath);
    $oldTime = filemtime($cachePath);
    $same = (new AssetMinifier($public, $base, $cdn, true, true))->url($prefix . 'css/main.css?v=original');
    clearstatcache(true, $cachePath);
    $assert($same === $cssUrl && filemtime($cachePath) === $oldTime, 'Warm cache must not be rewritten.');
    file_put_contents($source . '/css/imported.css', '.imported { margin: 9px; }');
    $updated = (new AssetMinifier($public, $base, $cdn, true, true))->url($prefix . 'css/main.css?v=original');
    $assert($updated !== $cssUrl, 'Imported CSS changes must invalidate the parent cache.');

    $cssBundle = $minifier->bundle([$prefix . 'css/other.css', $prefix . 'css/third.css'], 'css');
    $assert(count($cssBundle) === 1 && str_starts_with($cssBundle[0], $cdn . '/assets/minify/'), 'Explicit CSS declarations must bundle safely.');
    $ordered = $minifier->bundle([$prefix . 'css/other.css', $prefix . 'css/main.css', $prefix . 'css/third.css'], 'css');
    $assert(count($ordered) === 3, 'CSS imports must remain cascade-order boundaries.');
    $jsBundle = $minifier->bundle([$prefix . 'js/first.js', $prefix . 'js/second.js'], 'js', false, 'cache/data/minify/all.min.js');
    $js = $read($jsBundle[0]);
    $assert(count($jsBundle) === 1 && str_contains($js, 'Keep JS license') && !str_contains($js, 'remove comment'), 'JS bundle or license retention failed.');
    if (isset($export['export-js'])) file_put_contents($export['export-js'], $js);
    $nativeJs = $minifier->url($prefix . 'js/first.js');
    $assert(str_starts_with($nativeJs, $cdn . '/assets/themes/fixture/js/fgmin-'), 'Native JS must keep its loader-relative directory.');
    $assert($minifier->bundle([$nativeJs], 'js', true) === [$prefix . 'js/first.js'], 'Template disable=true must recover the original URL.');
    $disabled = new AssetMinifier($public, $base, $cdn, false, false);
    $assert($disabled->url($prefix . 'js/first.js') === $prefix . 'js/first.js', 'Disabled JS changed the URL.');
    $assert($disabled->url($prefix . 'css/main.css') === $prefix . 'css/main.css', 'Disabled CSS changed the URL.');
    $cssOnly = new AssetMinifier($public, $base, $cdn, true, false);
    $assert($cssOnly->url($prefix . 'js/first.js') === $prefix . 'js/first.js', 'CSS/JS switches are not independent.');
    $remote = 'https://not-contacted.example.test/remote.js';
    $assert($minifier->bundle([$remote], 'js') === [$remote], 'External sources must not be fetched.');
    foreach (['/../private.css', '/%2e%2e/private.css', 'file:///etc/private.css', 'php://filter/private.css'] as $unsafe) {
        $assert($minifier->url($unsafe) === $unsafe, 'An unsafe source URL was read.');
    }
    file_put_contents($temporary . '/private.css', 'PRIVATE_SENTINEL');
    file_put_contents($source . '/css/unsafe.css', '@import "../../../../../private.css"; .safe { margin: 0px; }');
    $assert(!str_contains($read($minifier->url($prefix . 'css/unsafe.css')), 'PRIVATE_SENTINEL'), 'CSS imports read outside published assets.');
    $link = $source . '/css/link.css';
    if (@symlink($temporary . '/private.css', $link)) {
        $assert($minifier->url($prefix . 'css/link.css') === $prefix . 'css/link.css', 'Symlink source was accepted.');
    }
    foreach ([
        ['files' => ['javascript:alert(1).js'], 'type' => 'js'],
        ['files' => [$prefix . 'js/first.js'], 'type' => 'js', 'output' => '../../outside.js'],
        ['files' => [$prefix . 'js/first.js'], 'type' => 'php'],
    ] as $invalid) {
        try {
            (new MinifyTemplatePlugin($minifier))->render($invalid);
            throw new RuntimeException('Unsafe Smarty minify declaration accepted.');
        } catch (InvalidArgumentException) {
        }
    }
    $template = '{minify files=array("' . $prefix . 'js/first.js", "' . $prefix . 'js/second.js") type="js" output="cache/data/minify/all.min.js" disable=false}';
    file_put_contents($temporary . '/views/header.tpl', $template);
    $html = (new SmartyRenderer($temporary . '/compile', null, $minifier))->render($temporary . '/views', 'header.tpl');
    $assert(substr_count($html, '<script ') === 1 && str_contains($html, '/assets/minify/'), 'Legacy Smarty minify call was not compiled as a bundle.');
    $fallback = (new SmartyRenderer($temporary . '/compile', null, $disabled))->render($temporary . '/views', 'header.tpl');
    $assert(substr_count($fallback, '<script ') === 2 && !str_contains($fallback, '/assets/minify/'), 'Disabled Smarty minify must preserve file order and original tags.');
    file_put_contents($temporary . '/views/legacy.tpl', '{minify files=array("{if $cdn_link != false}{$cdn_link}{$theme_path}{else}{$theme_path}{/if}js/first.js", "{$theme_path}js/second.js") type="js" output="cache/data/minify/all.min.js" disable=false}');
    $legacy = (new SmartyRenderer($temporary . '/compile', null, $minifier))->render($temporary . '/views', 'legacy.tpl', ['cdn_link' => false, 'theme_path' => $prefix]);
    $assert(substr_count($legacy, '<script ') === 1 && str_contains($legacy, '/assets/minify/'), 'Legacy nested Smarty asset expressions were not preserved.');
    // A non-writable cache must not take the original page down or leak warnings.
    foreach (glob($source . '/js/fgmin-*') ?: [] as $cached) unlink($cached);
    $lockPath = $source . '/js/.fusiongen-minify.lock';
    if (is_file($lockPath)) unlink($lockPath);
    mkdir($lockPath);
    $warningCount = 0;
    set_error_handler(static function (int $severity) use (&$warningCount): bool {
        if (error_reporting() & $severity) $warningCount++;
        return true;
    });
    try {
        $original = $prefix . 'js/first.js';
        $assert((new AssetMinifier($public, $base, $cdn, true, true))->url($original) === $original, 'Cache failure must serve the original URL.');
        $assert($warningCount === 0, 'Cache failure leaked PHP warnings.');
    } finally {
        restore_error_handler();
    }
} finally {
    $entries = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($temporary, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($entries as $entry) {
        if ($entry->isDir() && !$entry->isLink()) rmdir($entry->getPathname()); else unlink($entry->getPathname());
    }
    rmdir($temporary);
}
echo "Asset minify contract passed: CSS/JS, legacy Smarty, independent flags, CDN, imports, relative paths, licenses, cache invalidation, disabled mode and source confinement.\n";
