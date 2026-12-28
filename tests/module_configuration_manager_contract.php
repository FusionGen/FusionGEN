<?php

declare(strict_types=1);

use FusionGen\Modules\ModuleConfigurationManager;
use FusionGen\Modules\ModuleDiscovery;
use Tests\Support\AcceptingManifestValidator;

require __DIR__ . '/../app/FusionGen/Configuration/PhpArrayExporter.php';
require __DIR__ . '/../app/FusionGen/Packages/PackageType.php';
require __DIR__ . '/../app/FusionGen/Packages/ManifestValidator.php';
require __DIR__ . '/../app/FusionGen/Modules/ModuleDiscovery.php';
require __DIR__ . '/../app/FusionGen/Modules/ModuleConfigurationManager.php';
require __DIR__ . '/Support/AcceptingManifestValidator.php';

$root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fusiongen-module-config-' . bin2hex(random_bytes(8));
$modules = $root . DIRECTORY_SEPARATOR . 'modules';
$module = $modules . DIRECTORY_SEPARATOR . 'sample';
$config = $module . DIRECTORY_SEPARATOR . 'Config';

try {
    mkdir($config, 0775, true);
    file_put_contents(
        $module . DIRECTORY_SEPARATOR . 'manifest.json',
        json_encode(['name' => 'Sample'], JSON_THROW_ON_ERROR),
    );
    file_put_contents(
        $config . DIRECTORY_SEPARATOR . 'Configuration.php',
        <<<'PHP'
<?php

return [
    'enabled' => [
        'file' => 'Config/Settings.php',
        'type' => 'boolean',
        'label' => 'Sample.enabled',
    ],
    'limit' => [
        'file' => 'Config/Settings.php',
        'type' => 'integer',
        'label' => 'Sample.limit',
        'min' => 1,
        'max' => 10,
    ],
    'realms' => [
        'file' => 'Config/Settings.php',
        'type' => 'integer_list',
        'label' => 'Sample.realms',
        'min' => 1,
        'max' => 20,
    ],
    'label' => [
        'file' => 'Config/Links.php',
        'type' => 'string',
        'label' => 'Sample.label',
    ],
];
PHP,
    );
    file_put_contents(
        $config . DIRECTORY_SEPARATOR . 'Settings.php',
        <<<'PHP'
<?php

return [
    'enabled' => true,
    'limit' => 5,
    'realms' => [1, 2],
    'untouched' => ['keep' => true],
];
PHP,
    );
    file_put_contents(
        $config . DIRECTORY_SEPARATOR . 'Links.php',
        "<?php\n\nreturn ['label' => 'Default'];\n",
    );

    $manager = new ModuleConfigurationManager(new ModuleDiscovery($modules, new AcceptingManifestValidator()));
    $configuration = $manager->configuration('sample');
    if (
        !$manager->hasConfiguration('sample')
        || count($configuration['fields']) !== 4
        || $configuration['fields'][1]['value'] !== 5
        || $configuration['fields'][2]['value'] !== [1, 2]
    ) {
        throw new RuntimeException('Module configuration values were not read from Config/*.php files.');
    }
    $manager->save('sample', ['enabled' => '0', 'limit' => '7', 'realms' => '2, 4, 4', 'label' => 'Configured']);
    $configuration = $manager->configuration('sample');
    if (
        $configuration['fields'][0]['value'] !== false
        || $configuration['fields'][1]['value'] !== 7
        || $configuration['fields'][2]['value'] !== [2, 4]
        || $configuration['fields'][3]['value'] !== 'Configured'
    ) {
        throw new RuntimeException('Module configuration values were not typed and written correctly.');
    }
    $settings = require $config . DIRECTORY_SEPARATOR . 'Settings.php';
    $links = require $config . DIRECTORY_SEPARATOR . 'Links.php';
    if (
        $settings !== [
            'enabled' => false,
            'limit' => 7,
            'realms' => [2, 4],
            'untouched' => ['keep' => true],
        ]
        || $links !== ['label' => 'Configured']
    ) {
        throw new RuntimeException('Declared values must be written to their own config files while preserving unrelated settings.');
    }

    $empty = ['enabled' => '1', 'limit' => '7', 'realms' => '', 'label' => 'Configured'];
    try {
        $manager->save('sample', $empty);
        throw new LogicException('Required list accepted an empty value.');
    } catch (RuntimeException) {
        // Required lists must still reject empty input.
    }

    $metadata = $config . DIRECTORY_SEPARATOR . 'Configuration.php';
    $source = (string) file_get_contents($metadata);
    file_put_contents($metadata, str_replace(
        "'type' => 'integer_list',",
        "'type' => 'integer_list', 'allow_empty_list' => true,",
        $source,
    ));
    $manager->save('sample', $empty);
    if ($manager->configuration('sample')['fields'][2]['value'] !== []) {
        throw new RuntimeException('An optional realm list must round-trip as an empty array.');
    }

    echo "Module configuration manager contract passed.\n";
} finally {
    foreach (['Configuration.php', 'Settings.php', 'Links.php'] as $file) {
        $path = $config . DIRECTORY_SEPARATOR . $file;
        if (is_file($path)) {
            unlink($path);
        }
    }
    if (is_file($module . DIRECTORY_SEPARATOR . 'manifest.json')) {
        unlink($module . DIRECTORY_SEPARATOR . 'manifest.json');
    }
    if (is_dir($config)) {
        rmdir($config);
    }
    if (is_dir($module)) {
        rmdir($module);
    }
    if (is_dir($modules)) {
        rmdir($modules);
    }
    if (is_dir($root)) {
        rmdir($root);
    }
}
