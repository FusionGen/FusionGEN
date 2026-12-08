<?php

declare(strict_types=1);

use FusionGen\Assets\AssetRegistry;
use FusionGen\Assets\AssetSynchronizer;
use FusionGen\Assets\AssetUrlGenerator;
use FusionGen\Packages\PackageType;

require __DIR__ . '/../app/FusionGen/Packages/PackageType.php';
require __DIR__ . '/../app/FusionGen/Assets/AssetRegistry.php';
require __DIR__ . '/../app/FusionGen/Assets/AssetSynchronizer.php';
require __DIR__ . '/../app/FusionGen/Assets/AssetUrlGenerator.php';

final class InMemoryAssetRegistry implements AssetRegistry
{
    /** @var array<string, array<string, array<string, mixed>>> */
    private array $records = [];

    public function recordsFor(PackageType $type, string $slug): array
    {
        return $this->records[$type->value . ':' . $slug] ?? [];
    }

    public function upsert(PackageType $type, string $slug, array $record): void
    {
        $this->records[$type->value . ':' . $slug][(string) $record['source_path']] = $record;
    }

    public function delete(PackageType $type, string $slug, string $sourcePath): void
    {
        unset($this->records[$type->value . ':' . $slug][$sourcePath]);
    }
}

function contractAssert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function removeTree(string $path): void
{
    if (!is_dir($path)) {
        return;
    }

    $entries = array_diff(scandir($path) ?: [], ['.', '..']);
    foreach ($entries as $entry) {
        $entryPath = $path . DIRECTORY_SEPARATOR . $entry;
        if (is_dir($entryPath) && !is_link($entryPath)) {
            removeTree($entryPath);
        } else {
            unlink($entryPath);
        }
    }
    rmdir($path);
}

$root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fusiongen-assets-' . bin2hex(random_bytes(8));
$source = $root . DIRECTORY_SEPARATOR . 'modules' . DIRECTORY_SEPARATOR . 'news' . DIRECTORY_SEPARATOR . 'Assets';
$public = $root . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'assets';
$locks = $root . DIRECTORY_SEPARATOR . 'locks';
mkdir(dirname($public), 0700, true);
define('FCPATH', dirname($public) . DIRECTORY_SEPARATOR);
define('WRITEPATH', $root . DIRECTORY_SEPARATOR);

try {
    mkdir($source . DIRECTORY_SEPARATOR . 'css', 0775, true);
    file_put_contents($source . DIRECTORY_SEPARATOR . 'css' . DIRECTORY_SEPARATOR . 'news.css', 'body{}');

    $registry = new InMemoryAssetRegistry();
    $synchronizer = new AssetSynchronizer($registry, $public, $locks);
    $first = $synchronizer->sync(PackageType::Module, 'news', $source);
    $publicFile = $public . DIRECTORY_SEPARATOR . 'modules' . DIRECTORY_SEPARATOR . 'news' . DIRECTORY_SEPARATOR . 'css' . DIRECTORY_SEPARATOR . 'news.css';
    contractAssert($first['copied'] === 1 && is_file($publicFile), 'New asset was not published.');
    $generator = new AssetUrlGenerator($registry, 'https://fusiongen.test/');
    $url = $generator->module('news', 'css/news.css');
    contractAssert(str_starts_with($url, 'https://fusiongen.test/assets/modules/news/css/news.css?v='), 'Asset URL was not generated from the registry.');
    $moduleUrls = $generator->moduleAssets('news', ['css/news.css', 'css/missing.css']);
    contractAssert(array_keys($moduleUrls) === ['css/news.css'], 'Module assets were not resolved with one filtered registry read.');

    file_put_contents($source . DIRECTORY_SEPARATOR . 'css' . DIRECTORY_SEPARATOR . 'news.css', 'body { color: blue; }');
    $second = $synchronizer->sync(PackageType::Module, 'news', $source);
    contractAssert($second['copied'] === 1 && file_get_contents($publicFile) === 'body { color: blue; }', 'Changed asset was not republished.');
    $record = $registry->recordsFor(PackageType::Module, 'news')['css/news.css'];
    contractAssert(strlen((string) $record['version']) === 12, 'Asset cache version was not recorded.');

    unlink($publicFile);
    $physicalGenerator = new AssetUrlGenerator(
        $registry,
        'https://fusiongen.test/',
        $public,
        $root . DIRECTORY_SEPARATOR . 'modules',
        $root . DIRECTORY_SEPARATOR . 'themes',
    );
    contractAssert(
        $physicalGenerator->moduleAssets('news', ['css/news.css']) === [],
        'A missing physical asset was still exposed as published.',
    );
    $restored = $synchronizer->sync(PackageType::Module, 'news', $source);
    contractAssert(
        $restored['copied'] === 1
        && is_file($publicFile)
        && file_get_contents($publicFile) === 'body { color: blue; }',
        'A missing published asset was not restored from its package source.',
    );

    file_put_contents(
        $source . DIRECTORY_SEPARATOR . 'css' . DIRECTORY_SEPARATOR . 'news.css',
        'body { color: red; }',
    );
    clearstatcache(true, $source . DIRECTORY_SEPARATOR . 'css' . DIRECTORY_SEPARATOR . 'news.css');
    contractAssert(
        $physicalGenerator->moduleAssets('news', ['css/news.css']) === [],
        'A changed source asset was still exposed as current.',
    );
    $sourceUpdate = $synchronizer->sync(PackageType::Module, 'news', $source);
    contractAssert(
        $sourceUpdate['copied'] === 1
        && file_get_contents($publicFile) === 'body { color: red; }',
        'A changed source asset was not automatically publishable.',
    );

    file_put_contents(
        $publicFile,
        str_repeat('x', strlen('body { color: red; }')),
    );
    $repaired = $synchronizer->sync(PackageType::Module, 'news', $source);
    contractAssert(
        $repaired['copied'] === 1
        && file_get_contents($publicFile) === 'body { color: red; }',
        'A corrupted published asset was not repaired from its package source.',
    );

    unlink($source . DIRECTORY_SEPARATOR . 'css' . DIRECTORY_SEPARATOR . 'news.css');
    $third = $synchronizer->sync(PackageType::Module, 'news', $source);
    contractAssert($third['removed'] === 1 && !is_file($publicFile), 'Deleted asset was not cleaned up.');

    file_put_contents($source . DIRECTORY_SEPARATOR . '.gitignore', "build/\n");
    file_put_contents($source . DIRECTORY_SEPARATOR . 'index.html', 'Directory access denied.');
    file_put_contents($source . DIRECTORY_SEPARATOR . 'package.json', '{}');
    $ignored = $synchronizer->sync(PackageType::Module, 'news', $source);
    contractAssert(
        $ignored === ['copied' => 0, 'unchanged' => 0, 'removed' => 0]
        && !is_file($public . DIRECTORY_SEPARATOR . 'modules' . DIRECTORY_SEPARATOR . 'news' . DIRECTORY_SEPARATOR . '.gitignore')
        && !is_file($public . DIRECTORY_SEPARATOR . 'modules' . DIRECTORY_SEPARATOR . 'news' . DIRECTORY_SEPARATOR . 'index.html')
        && !is_file($public . DIRECTORY_SEPARATOR . 'modules' . DIRECTORY_SEPARATOR . 'news' . DIRECTORY_SEPARATOR . 'package.json'),
        'Development metadata must be ignored instead of published.',
    );

    file_put_contents($source . DIRECTORY_SEPARATOR . 'forbidden.php', '<?php echo "unsafe";');
    try {
        $synchronizer->sync(PackageType::Module, 'news', $source);
        throw new RuntimeException('PHP asset was accepted.');
    } catch (RuntimeException $exception) {
        contractAssert($exception->getMessage() === 'Asset file "forbidden.php" is not publishable.', 'Unexpected forbidden-asset failure.');
    }

    // Theme-owned module assets share the theme registry, never the native module.
    $themeAssets = $root . '/themes/fixture/Assets';
    $themeModule = $root . '/themes/fixture/modules/news/Assets';
    mkdir($themeAssets . '/css', 0775, true);
    mkdir($themeModule . '/js', 0775, true);
    file_put_contents($themeAssets . '/css/style.css', 'body{}');
    file_put_contents($themeModule . '/js/news.js', 'window.fixture = true;');
    $themeSync = $synchronizer->sync(PackageType::Theme, 'fixture', $themeAssets, [
        'modules/news' => $themeModule,
    ]);
    contractAssert($themeSync['copied'] === 2, 'Theme module assets were not published with the theme.');
    contractAssert(
        $physicalGenerator->theme('fixture', 'modules/news/js/news.js') !== null,
        'Published theme module assets must resolve from their nested source path.',
    );
    file_put_contents($themeModule . '/js/news.js', 'window.fixture = false;');
    clearstatcache();
    contractAssert(
        $physicalGenerator->themeAssets('fixture', ['modules/news/js/news.js']) === [],
        'A modified theme module asset must not retain a stale URL.',
    );
    $synchronizer->sync(PackageType::Theme, 'fixture', $themeAssets, ['modules/news' => $themeModule]);
    unlink($themeModule . '/js/news.js');
    $themeSync = $synchronizer->sync(PackageType::Theme, 'fixture', $themeAssets, ['modules/news' => $themeModule]);
    contractAssert($themeSync['removed'] === 1, 'Deleted theme module assets were not pruned.');
    try {
        $synchronizer->sync(PackageType::Theme, 'fixture', $themeAssets, ['../escape' => $themeModule]);
        throw new RuntimeException('Unsafe additional asset prefix was accepted.');
    } catch (RuntimeException $exception) {
        contractAssert($exception->getMessage() !== 'Unsafe additional asset prefix was accepted.', 'Asset prefix traversal must be rejected.');
    }

    echo "Asset synchronization contract passed.\n";
} finally {
    removeTree($root);
}
