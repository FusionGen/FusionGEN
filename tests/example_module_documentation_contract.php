<?php

declare(strict_types=1);

require __DIR__ . '/Support/render_bootstrap.php';

use FusionGen\Rendering\SmartyRenderer;

if (!function_exists('lang')) {
    function lang(string $key): string
    {
        return $key;
    }
}

require __DIR__ . '/../vendor/smarty/smarty/libs/Smarty.class.php';
require __DIR__ . '/../app/FusionGen/Localization/LanguagePhrase.php';
require __DIR__ . '/../app/FusionGen/Rendering/FusionGenSmartySecurity.php';
require __DIR__ . '/../app/FusionGen/Rendering/SmartyRenderer.php';

$root = __DIR__ . '/../examples/modules/example';
$required = [
    'manifest.json',
    'README.md',
    'Config/Configuration.php',
    'Config/Routes.php',
    'Config/Services.php',
    'Config/Settings.php',
    'Config/Settings.php.dist',
    'Controllers/ExampleController.php',
    'Controllers/ExampleAdminController.php',
    'Infrastructure/GreetingService.php',
    'Views/index.tpl',
    'Views/admin.tpl',
    'Assets/css/example.css',
    'Assets/css/admin.css',
    'Assets/js/example.js',
    'Assets/js/admin.js',
];
foreach ($required as $relative) {
    if (!is_file($root . '/' . $relative)) {
        throw new RuntimeException('The example module is missing ' . $relative . '.');
    }
}

$manifest = json_decode(
    (string) file_get_contents($root . '/manifest.json'),
    true,
    512,
    JSON_THROW_ON_ERROR,
);
if (
    !is_array($manifest)
    || array_key_exists('configuration', $manifest)
    || array_key_exists('namespace', $manifest)
    || array_key_exists('routeProvider', $manifest)
    || ($manifest['permissions']['view']['default'] ?? null) !== true
    || ($manifest['permissions']['manage']['default'] ?? null) !== false
) {
    throw new RuntimeException('The example manifest violates the native module contract.');
}

$languageKeys = null;
foreach (['en', 'fr', 'es', 'ro', 'de'] as $locale) {
    $phrases = require $root . '/Language/' . $locale . '/Example.php';
    if (!is_array($phrases) || $phrases === []) {
        throw new RuntimeException('The example language file is invalid for ' . $locale . '.');
    }
    $keys = array_keys($phrases);
    sort($keys);
    if ($languageKeys === null) {
        $languageKeys = $keys;
    } elseif ($keys !== $languageKeys) {
        throw new RuntimeException('The example language keys differ for ' . $locale . '.');
    }
}

$controller = (string) file_get_contents($root . '/Controllers/ExampleController.php');
foreach (['implements AutoRouteController', 'getIndex()', 'getStatus()', 'postSubmit()', 'validateData(', "module_service('example', 'greeting')", "scripts: ['js/example.js']"] as $expected) {
    if (!str_contains($controller, $expected)) {
        throw new RuntimeException('The example public controller is missing ' . $expected . '.');
    }
}

$admin = (string) file_get_contents($root . '/Controllers/ExampleAdminController.php');
$routes = (string) file_get_contents($root . '/Config/Routes.php');
foreach (['ExampleAdminController', 'AdminPageRenderer', 'moduleConfiguration', 'validateData('] as $expected) {
    if (!str_contains($admin, $expected)) {
        throw new RuntimeException('The example ACP controller is missing ' . $expected . '.');
    }
}
foreach (['implements ModuleRouteProvider', 'example.admin.index', 'permission:example.manage'] as $expected) {
    if (!str_contains($routes, $expected)) {
        throw new RuntimeException('The example routes are missing ' . $expected . '.');
    }
}

if (is_dir(__DIR__ . '/../modules/example')) {
    throw new RuntimeException('The documentation example must not be installed as a runtime module.');
}

$compile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fusiongen-example-smarty-' . bin2hex(random_bytes(8));
try {
    if (!mkdir($compile, 0700)) {
        throw new RuntimeException('The example Smarty compile directory could not be created.');
    }
    $renderer = new SmartyRenderer($compile);
    $text = [
        'title' => 'Example',
        'intro' => 'Introduction',
        'name' => 'Name',
        'nameHelp' => 'Help',
        'submit' => 'Submit',
        'checkingStatus' => 'Checking',
        'statusUnavailable' => 'Unavailable',
    ];
    $public = $renderer->render($root . '/Views', 'index.tpl', [
        'action' => '/example/submit',
        'statusUrl' => '/example/status',
        'name' => '<script>',
        'maxNameLength' => 40,
        'message' => '<strong>message</strong>',
        'errors' => ['name' => '<em>invalid</em>'],
        'hasErrors' => true,
        'csrfName' => 'csrf_test',
        'csrfHash' => 'hash',
        'text' => $text,
    ]);
    if (
        str_contains($public, '<script>')
        || str_contains($public, '<strong>message</strong>')
        || str_contains($public, '<em>invalid</em>')
        || !str_contains($public, 'data-example-form')
    ) {
        throw new RuntimeException('The example public Smarty view is unsafe or incomplete.');
    }

    $admin = $renderer->render($root . '/Views', 'admin.tpl', [
        'action' => '/example/admin',
        'values' => ['enabled' => '1', 'max_name_length' => '40'],
        'errors' => [],
        'hasErrors' => false,
        'message' => 'Saved',
        'hasMessage' => true,
        'csrfName' => 'csrf_test',
        'csrfHash' => 'hash',
        'text' => [
            'adminTitle' => 'Administration',
            'adminDescription' => 'Description',
            'configEnabled' => 'Enabled',
            'configMaxNameLength' => 'Maximum',
            'yes' => 'Yes',
            'no' => 'No',
            'save' => 'Save',
        ],
    ]);
    if (!str_contains($admin, 'example-admin-card') || !str_contains($admin, 'selected')) {
        throw new RuntimeException('The example ACP Smarty view is incomplete.');
    }
} finally {
    removeExampleTestDirectory($compile);
}

echo "Example module documentation contract passed.\n";

function removeExampleTestDirectory(string $directory): void
{
    if (!is_dir($directory)) {
        return;
    }
    foreach (scandir($directory) ?: [] as $entry) {
        if ($entry === '.' || $entry === '..') {
            continue;
        }
        $path = $directory . DIRECTORY_SEPARATOR . $entry;
        if (is_dir($path)) {
            removeExampleTestDirectory($path);
        } else {
            unlink($path);
        }
    }
    rmdir($directory);
}
