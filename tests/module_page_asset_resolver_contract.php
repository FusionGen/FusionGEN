<?php

declare(strict_types=1);

use FusionGen\Assets\AssetRegistry;
use FusionGen\Assets\AssetUrlGenerator;
use FusionGen\Modules\ModuleManager;
use FusionGen\Packages\PackageType;
use FusionGen\Themes\ModulePageAssetResolver;

require __DIR__ . '/../vendor/autoload.php';

final class ModulePageAssetRegistry implements AssetRegistry
{
    /** @param array<string, array<string, mixed>> $records */
    public function __construct(private readonly array $records)
    {
    }

    public function recordsFor(PackageType $type, string $slug): array
    {
        return $type === PackageType::Module && $slug === 'demo'
            ? $this->records
            : [];
    }

    public function upsert(PackageType $type, string $slug, array $record): void
    {
        throw new RuntimeException('The read-only contract registry cannot be changed.');
    }

    public function delete(PackageType $type, string $slug, string $sourcePath): void
    {
        throw new RuntimeException('The read-only contract registry cannot be changed.');
    }
}

/** @param array<string, array<string, mixed>> $records */
function pageAssetRecord(array &$records, string $path): void
{
    $records[$path] = [
        'source_path' => $path,
        'public_path' => 'assets/modules/demo/' . $path,
        'version' => '123456789abc',
        'status' => 'published',
    ];
}

/** @param array<string, string> $files */
function removePageAssetTree(string $root, array $files): void
{
    foreach (array_keys($files) as $path) {
        @unlink($root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path));
    }
    @rmdir($root . DIRECTORY_SEPARATOR . 'css');
    @rmdir($root . DIRECTORY_SEPARATOR . 'js');
    @rmdir($root);
}

$root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fusiongen-page-assets-' . bin2hex(random_bytes(8));
$sourceRoot = $root . DIRECTORY_SEPARATOR . 'demo' . DIRECTORY_SEPARATOR . 'Assets';
$files = [
    'css/style.css' => 'body {}',
    'css/dashboard.css' => '.dashboard {}',
    'js/mod.js' => "'use strict';",
    'js/dashboard.js' => "'use strict';",
];

try {
    mkdir($sourceRoot . DIRECTORY_SEPARATOR . 'css', 0775, true);
    mkdir($sourceRoot . DIRECTORY_SEPARATOR . 'js', 0775, true);
    $records = [];
    foreach ($files as $path => $contents) {
        file_put_contents(
            $sourceRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path),
            $contents,
        );
        pageAssetRecord($records, $path);
    }

    $moduleManager = (new ReflectionClass(ModuleManager::class))->newInstanceWithoutConstructor();
    $resolver = new ModulePageAssetResolver(
        new AssetUrlGenerator(new ModulePageAssetRegistry($records), 'https://fusiongen.test/'),
        $moduleManager,
        $root,
    );
    $assets = $resolver->resolve(
        'demo',
        ['css/dashboard.css', 'css/dashboard.css'],
        ['js/mod.js', 'js/dashboard.js'],
    );
    if (count($assets->styles) !== 2 || count($assets->scripts) !== 2) {
        throw new RuntimeException('Multiple module page CSS or JavaScript files were not resolved.');
    }
    if (
        !str_contains($assets->styles[0], '/css/style.css?')
        || !str_contains($assets->styles[1], '/css/dashboard.css?')
        || !str_contains($assets->scripts[0], '/js/mod.js?')
    ) {
        throw new RuntimeException('Module page asset order or versioned URLs are incorrect.');
    }
    $single = $resolver->resolve('demo', 'css/dashboard.css', 'js/mod.js');
    if (count($single->styles) !== 2 || count($single->scripts) !== 1) {
        throw new RuntimeException('Single module page asset strings are not supported.');
    }
    $optionalScript = $resolver->optionalScript('demo', 'js/dashboard.js');
    if ($optionalScript === null || !str_contains($optionalScript, '/js/dashboard.js?')) {
        throw new RuntimeException('An existing optional module script was not resolved.');
    }
    if ($resolver->optionalScript('demo', 'js/missing.js') !== null) {
        throw new RuntimeException('A missing optional module script must not be published.');
    }
    $optionalStyle = $resolver->optionalStyle('demo', 'css/dashboard.css');
    if ($optionalStyle === null || !str_contains($optionalStyle, '/css/dashboard.css?')) {
        throw new RuntimeException('An existing optional module stylesheet was not resolved.');
    }

    foreach (['https://evil.test/evil.css', '../css/dashboard.css', 'js/mod.js'] as $unsafe) {
        try {
            $resolver->resolve('demo', $unsafe);
            throw new RuntimeException('Unsafe CSS asset path was accepted: ' . $unsafe);
        } catch (RuntimeException $exception) {
            if ($exception->getMessage() !== 'Module page asset path is invalid.') {
                throw $exception;
            }
        }
    }

    echo 'Module page asset resolver contract passed.' . PHP_EOL;
} finally {
    removePageAssetTree($sourceRoot, $files);
    @rmdir($root . DIRECTORY_SEPARATOR . 'demo');
    @rmdir($root);
}
