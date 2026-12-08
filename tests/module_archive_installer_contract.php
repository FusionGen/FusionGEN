<?php

declare(strict_types=1);

use FusionGen\Modules\ModuleArchiveInstaller;
use Tests\Support\AcceptingManifestValidator;

require __DIR__ . '/../vendor/autoload.php';

require __DIR__ . '/../app/FusionGen/Packages/PackageType.php';
require __DIR__ . '/../app/FusionGen/Packages/ManifestValidator.php';
require __DIR__ . '/../app/FusionGen/Modules/ModuleArchiveInstaller.php';
require __DIR__ . '/Support/AcceptingManifestValidator.php';

define('ROOTPATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);
$root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fusiongen-module-archive-' . bin2hex(random_bytes(8));
$modules = $root . DIRECTORY_SEPARATOR . 'modules';
$archivePath = $root . DIRECTORY_SEPARATOR . 'sample.zip';
$unsafeArchivePath = $root . DIRECTORY_SEPARATOR . 'unsafe.zip';

try {
    mkdir($modules, 0775, true);
    $archive = new ZipArchive();
    if ($archive->open($archivePath, ZipArchive::CREATE) !== true) {
        throw new RuntimeException('Could not create the module archive test fixture.');
    }
    $archive->addFromString('sample/manifest.json', '{"name":"Sample"}');
    $archive->addFromString('sample/Config/Routes.php', "<?php\n");
    $archive->addFromString('sample/install.sql', 'SELECT 1;');
    $archive->close();

    $validator = new AcceptingManifestValidator();
    $slug = (new ModuleArchiveInstaller($modules, $validator))->install($archivePath);
    if (
        $slug !== 'sample'
        || !is_file($modules . DIRECTORY_SEPARATOR . 'sample' . DIRECTORY_SEPARATOR . 'manifest.json')
        || !is_file($modules . DIRECTORY_SEPARATOR . 'sample' . DIRECTORY_SEPARATOR . 'install.sql')
        || count($validator->validations) !== 1
    ) {
        throw new RuntimeException('Validated native module archive was not installed as expected.');
    }

    $archive = new ZipArchive();
    if ($archive->open($unsafeArchivePath, ZipArchive::CREATE) !== true) {
        throw new RuntimeException('Could not create the unsafe archive test fixture.');
    }
    $archive->addFromString('unsafe/manifest.json', '{"name":"Unsafe"}');
    $archive->addFromString('unsafe/Config/Routes.php', "<?php\n");
    $archive->addFromString('unsafe/../escaped.php', "<?php\n");
    $archive->close();

    try {
        (new ModuleArchiveInstaller($modules, new AcceptingManifestValidator()))->install($unsafeArchivePath);
        throw new RuntimeException('Unsafe module archive must be rejected.');
    } catch (RuntimeException $exception) {
        if ($exception->getMessage() === 'Unsafe module archive must be rejected.') {
            throw $exception;
        }
    }
    if (file_exists($root . DIRECTORY_SEPARATOR . 'escaped.php') || is_dir($modules . DIRECTORY_SEPARATOR . 'unsafe')) {
        throw new RuntimeException('Unsafe module archive must not write outside its staging area.');
    }

    echo "Module archive installer contract passed.\n";
} finally {
    if (is_file($archivePath)) {
        unlink($archivePath);
    }
    if (is_file($unsafeArchivePath)) {
        unlink($unsafeArchivePath);
    }
    $sample = $modules . DIRECTORY_SEPARATOR . 'sample';
    if (is_file($sample . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'Routes.php')) {
        unlink($sample . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'Routes.php');
    }
    if (is_dir($sample . DIRECTORY_SEPARATOR . 'Config')) {
        rmdir($sample . DIRECTORY_SEPARATOR . 'Config');
    }
    if (is_file($sample . DIRECTORY_SEPARATOR . 'manifest.json')) {
        unlink($sample . DIRECTORY_SEPARATOR . 'manifest.json');
    }
    if (is_file($sample . DIRECTORY_SEPARATOR . 'install.sql')) {
        unlink($sample . DIRECTORY_SEPARATOR . 'install.sql');
    }
    if (is_dir($sample)) {
        rmdir($sample);
    }
    if (is_dir($modules)) {
        rmdir($modules);
    }
    if (is_dir($root)) {
        rmdir($root);
    }
}
