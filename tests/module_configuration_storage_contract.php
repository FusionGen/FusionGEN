<?php

declare(strict_types=1);

$manager = (string) file_get_contents(__DIR__ . '/../app/FusionGen/Modules/ModuleConfigurationManager.php');
$services = (string) file_get_contents(__DIR__ . '/../app/Config/Services.php');
$documentation = (string) file_get_contents(__DIR__ . '/../docs/migration/14-module-configuration.md');

foreach (['Config/Configuration.php', 'Config/Settings.php', "'Config/Routes.php'", 'configurationPath', 'PhpArrayExporter::export($configuration)', 'file_put_contents($temporary', 'rename($temporary, $path)'] as $expected) {
    if (!str_contains($manager, $expected)) {
        throw new RuntimeException('Module configuration must use safe, atomic Config/*.php file storage.');
    }
}
foreach (['ModuleConfigurationRepository', 'ModuleConfigurationStore', 'fg_module_configuration_overrides', 'WRITEPATH'] as $forbidden) {
    if (str_contains($manager, $forbidden) || str_contains($documentation, $forbidden)) {
        throw new RuntimeException('Module configuration must not retain a database or writable-directory override layer.');
    }
}
if (str_contains($services, 'ModuleConfigurationRepository')) {
    throw new RuntimeException('Module configuration service must not use a database repository.');
}
foreach (glob(__DIR__ . '/../modules/*/manifest.json') ?: [] as $manifestFile) {
    $manifest = json_decode((string) file_get_contents($manifestFile), true, 512, JSON_THROW_ON_ERROR);
    if (array_key_exists('configuration', $manifest)) {
        throw new RuntimeException('Module configuration must never be stored in manifest.json: ' . $manifestFile);
    }
}

echo "Module configuration storage contract passed.\n";
