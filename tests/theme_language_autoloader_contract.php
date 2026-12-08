<?php

declare(strict_types=1);

use CodeIgniter\Autoloader\Autoloader;
use CodeIgniter\Autoloader\FileLocator;
use FusionGen\Localization\LanguagePhrase;
use FusionGen\Themes\ThemeDiscovery;
use FusionGen\Themes\ThemeLanguageAutoloader;
use Tests\Support\AcceptingManifestValidator;
use Tests\Support\PackageInstallationReaderStub;

require __DIR__ . '/../vendor/codeigniter4/framework/system/Autoloader/Autoloader.php';
require __DIR__ . '/../vendor/codeigniter4/framework/system/Autoloader/FileLocatorInterface.php';
require __DIR__ . '/../vendor/codeigniter4/framework/system/Autoloader/FileLocator.php';
require __DIR__ . '/../app/FusionGen/Packages/PackageType.php';
require __DIR__ . '/../app/FusionGen/Packages/PackageInstallationState.php';
require __DIR__ . '/../app/FusionGen/Packages/PackageInstallationReader.php';
require __DIR__ . '/../app/FusionGen/Packages/ManifestValidator.php';
require __DIR__ . '/../app/FusionGen/Localization/LanguagePhrase.php';
require __DIR__ . '/../app/FusionGen/Themes/ThemeDiscovery.php';
require __DIR__ . '/../app/FusionGen/Themes/ThemeLanguageAutoloader.php';
require __DIR__ . '/Support/AcceptingManifestValidator.php';
require __DIR__ . '/Support/PackageInstallationReaderStub.php';

$root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fusiongen-theme-language-' . bin2hex(random_bytes(8));
$theme = $root . DIRECTORY_SEPARATOR . 'my-theme';
$language = $theme . DIRECTORY_SEPARATOR . 'Language' . DIRECTORY_SEPARATOR . 'en';

try {
    mkdir($language, 0775, true);
    file_put_contents($theme . DIRECTORY_SEPARATOR . 'manifest.json', '{"name":"My theme"}');
    file_put_contents($language . DIRECTORY_SEPARATOR . 'MyTheme.php', "<?php\nreturn ['menuHome' => 'Home'];\n");

    $loader = new Autoloader($root . DIRECTORY_SEPARATOR . 'missing-composer-autoload.php');
    $loader->register();
    (new ThemeLanguageAutoloader(
        new ThemeDiscovery($root, new AcceptingManifestValidator()),
        new PackageInstallationReaderStub(['my-theme' => ['state' => 'enabled']]),
        $loader,
    ))->registerEnabled();

    if ($loader->getNamespace('Themes\\MyTheme') !== [$theme . DIRECTORY_SEPARATOR]) {
        throw new RuntimeException('Enabled theme root was not registered as a CI4 namespace.');
    }
    if ((new FileLocator($loader))->search('Language/en/MyTheme.php') !== [$language . DIRECTORY_SEPARATOR . 'MyTheme.php']) {
        throw new RuntimeException('CI4 cannot locate the registered theme language file.');
    }
    if (LanguagePhrase::key('menuHome', 'my-theme') !== 'MyTheme.menuHome') {
        throw new RuntimeException('Theme Smarty compatibility phrases must resolve to the CI4 theme language key.');
    }

    echo "Theme language autoloader contract passed.\n";
} finally {
    unlink($language . DIRECTORY_SEPARATOR . 'MyTheme.php');
    unlink($theme . DIRECTORY_SEPARATOR . 'manifest.json');
    rmdir($language);
    rmdir(dirname($language));
    rmdir($theme);
    rmdir($root);
}
