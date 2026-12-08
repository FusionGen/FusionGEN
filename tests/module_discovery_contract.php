<?php

declare(strict_types=1);

use FusionGen\Modules\ModuleDiscovery;
use Tests\Support\AcceptingManifestValidator;

require __DIR__ . '/../app/FusionGen/Packages/PackageType.php';
require __DIR__ . '/../app/FusionGen/Packages/ManifestValidator.php';
require __DIR__ . '/../app/FusionGen/Modules/ModuleDiscovery.php';
require __DIR__ . '/Support/AcceptingManifestValidator.php';

$root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fusiongen-modules-' . bin2hex(random_bytes(8));
$module = $root . DIRECTORY_SEPARATOR . 'news';
$brokenModule = $root . DIRECTORY_SEPARATOR . 'broken';

try {
    mkdir($module, 0775, true);
    mkdir($brokenModule, 0775, true);
    file_put_contents($module . DIRECTORY_SEPARATOR . 'manifest.json', '{"name":"News"}');
    file_put_contents($brokenModule . DIRECTORY_SEPARATOR . 'manifest.json', '{"name":');
    $validator = new AcceptingManifestValidator();
    $modules = (new ModuleDiscovery($root, $validator))->discover();

    if (count($modules) !== 1 || $modules[0]['slug'] !== 'news' || count($validator->validations) !== 1) {
        throw new RuntimeException('Module discovery must validate good manifests and fail closed for incomplete JSON.');
    }

    echo "Module discovery contract passed.\n";
} finally {
    unlink($module . DIRECTORY_SEPARATOR . 'manifest.json');
    unlink($brokenModule . DIRECTORY_SEPARATOR . 'manifest.json');
    rmdir($module);
    rmdir($brokenModule);
    rmdir($root);
}
