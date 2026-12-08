<?php

declare(strict_types=1);

$manifest = json_decode((string) file_get_contents(__DIR__ . '/../modules/admin/manifest.json'), true, 512, JSON_THROW_ON_ERROR);
$routes = (string) file_get_contents(__DIR__ . '/../modules/admin/Config/Routes.php');
$controller = (string) file_get_contents(__DIR__ . '/../modules/admin/Controllers/ModuleConfigurationAdminController.php');
$template = (string) file_get_contents(__DIR__ . '/../modules/admin/Views/module_configuration_form.tpl');

if (($manifest['permissions']['manage_module_configs']['default'] ?? null) !== false) {
    throw new RuntimeException('Module configuration permission must be explicit and deny-by-default.');
}
foreach (["get('admin/modules/(:segment)/config'", "post('admin/modules/(:segment)/config'", 'permission:admin.manage_module_configs'] as $expected) {
    if (!str_contains($routes, $expected)) {
        throw new RuntimeException('Native protected module configuration route is missing: ' . $expected);
    }
}
foreach ([
    'validateData(',
    'ModuleConfigurationManager',
    'configuration(',
    'save(',
    "lang('Admin.",
    'pageRenderer',
    "'integer_list'",
    'isIntegerList',
] as $expected) {
    if (!str_contains($controller, $expected)) {
        throw new RuntimeException('Module configuration must use CI4 validation, the safe configuration manager, Smarty and language phrases: ' . $expected);
    }
}
if (str_contains($controller, 'config.schema.json') || str_contains($controller, 'writable/config')) {
    throw new RuntimeException('Module configuration UI must use only native module Config files.');
}
if (str_contains($controller, '$_POST') || str_contains($controller, 'MX_Controller') || str_contains($controller, 'include(') || str_contains($controller, 'file_put_contents(')) {
    throw new RuntimeException('Module configuration controller must not execute or edit module PHP source.');
}
foreach ([
    "{lang('saveConfiguration', 'admin')}",
    '{$csrfName}',
    '{$csrfHash}',
    'admin-page-header',
    'inputmode="numeric"',
] as $expected) {
    if (!str_contains($template, $expected)) {
        throw new RuntimeException('Module configuration Smarty view must use translated text and CSRF: ' . $expected);
    }
}

echo "Admin module configuration contract passed.\n";
