<?php

declare(strict_types=1);

use CodeIgniter\Autoloader\Autoloader;
use FusionGen\Modules\ModuleAutoloader;
use FusionGen\Modules\ModuleDiscovery;
use Tests\Support\AcceptingManifestValidator;
use Tests\Support\PackageInstallationReaderStub;

require __DIR__ . '/../vendor/codeigniter4/framework/system/Autoloader/Autoloader.php';
require __DIR__ . '/../app/FusionGen/Packages/PackageType.php';
require __DIR__ . '/../app/FusionGen/Packages/PackageInstallationState.php';
require __DIR__ . '/../app/FusionGen/Packages/PackageInstallationReader.php';
require __DIR__ . '/../app/FusionGen/Packages/ManifestValidator.php';
require __DIR__ . '/../app/FusionGen/Modules/Events/ModuleEventProvider.php';
require __DIR__ . '/../app/FusionGen/Modules/ModuleDiscovery.php';
require __DIR__ . '/../app/FusionGen/Modules/ModuleAutoloader.php';
require __DIR__ . '/../app/FusionGen/Modules/ModuleRuntimeRegistry.php';
require __DIR__ . '/../app/FusionGen/Modules/ModuleDependencyGraph.php';
require __DIR__ . '/../app/FusionGen/Modules/EssentialModules.php';
require __DIR__ . '/Support/AcceptingManifestValidator.php';
require __DIR__ . '/Support/PackageInstallationReaderStub.php';

$root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fusiongen-module-autoloader-' . bin2hex(random_bytes(8));
$module = $root . DIRECTORY_SEPARATOR . 'news';
$source = $module;

try {
    mkdir($source, 0775, true);
    mkdir($source . DIRECTORY_SEPARATOR . 'Config', 0775, true);
    file_put_contents($module . DIRECTORY_SEPARATOR . 'manifest.json', '{"name":"News"}');
    file_put_contents($source . DIRECTORY_SEPARATOR . 'RouteMarker.php', "<?php\nnamespace Modules\\News;\nfinal class RouteMarker {}\n");
    file_put_contents(
        $source . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'Events.php',
        "<?php\nnamespace Modules\\News\\Config;\nfinal class Events implements \\FusionGen\\Modules\\Events\\ModuleEventProvider { public static int \$calls = 0; public function register(): void { self::\$calls++; } }\n",
    );

    $discovery = new ModuleDiscovery($root, new AcceptingManifestValidator());
    $installations = new PackageInstallationReaderStub(['news' => ['state' => 'enabled']]);
    $loader = new Autoloader($root . DIRECTORY_SEPARATOR . 'missing-composer-autoload.php');
    $loader->register();
    $moduleAutoloader = new ModuleAutoloader(new \FusionGen\Modules\ModuleRuntimeRegistry($discovery, $installations), $loader);
    $moduleAutoloader->registerEnabled();
    $moduleAutoloader->registerEnabled();

    if ($loader->getNamespace('Modules\\News') !== [$source . DIRECTORY_SEPARATOR] || !class_exists('Modules\\News\\RouteMarker')) {
        throw new RuntimeException('Enabled module source root was not registered as the expected CI4 PSR-4 namespace.');
    }
    if (\Modules\News\Config\Events::$calls !== 1) {
        throw new RuntimeException('Enabled module event providers must be discovered and registered exactly once.');
    }

    echo "Module autoloader contract passed.\n";
} finally {
    unlink($source . DIRECTORY_SEPARATOR . 'RouteMarker.php');
    unlink($source . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'Events.php');
    rmdir($source . DIRECTORY_SEPARATOR . 'Config');
    unlink($module . DIRECTORY_SEPARATOR . 'manifest.json');
    rmdir($module);
    rmdir($root);
}
