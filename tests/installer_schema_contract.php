<?php

declare(strict_types=1);

$installer = (string) file_get_contents(__DIR__ . '/../app/FusionGen/Installation/CmsSchemaInstaller.php');
$controller = (string) file_get_contents(__DIR__ . '/../app/Controllers/InstallerController.php');
$routes = (string) file_get_contents(__DIR__ . '/../app/Config/Routes.php');
$template = (string) file_get_contents(__DIR__ . '/../app/Views/install/schema.tpl');
$schema = (string) file_get_contents(__DIR__ . '/../install/SQL/database.sql');

foreach (['$tables === []', 'verifiedSchemaPath()', "'install' . DIRECTORY_SEPARATOR . 'SQL'", "tableExists('realms')"] as $expected) {
    if (!str_contains($installer, $expected)) {
        throw new RuntimeException('CMS schema import must be fixed-path and empty-database-only: ' . $expected);
    }
}
foreach (['initializeSchema()', "'confirm' => 'required|in_list[initialize]'", 'schemaInstaller()->canInitialize()'] as $expected) {
    if (!str_contains($controller, $expected)) {
        throw new RuntimeException('Schema installer action must use native CI4 confirmation validation: ' . $expected);
    }
}
foreach (["get('install/schema'", "post('install/schema'", '{$csrfName}', '{$csrfHash}', 'name="confirm" value="initialize"'] as $expected) {
    $source = str_starts_with($expected, "get('") || str_starts_with($expected, "post('") ? $routes : $template;
    if (!str_contains($source, $expected)) {
        throw new RuntimeException('Schema installer route or CSRF confirmation is missing: ' . $expected);
    }
}
if (str_contains($schema, '`failed_logins`')) {
    throw new RuntimeException('Fresh installations must not create the obsolete failed_logins table.');
}
if (!str_contains($schema, '`icon` varchar(64)')) {
    throw new RuntimeException('Fresh installations must include menu icons.');
}
foreach (['CREATE TABLE `menu_ucp`', '`permissionModule` varchar(80)', '`enabled` tinyint'] as $expected) {
    if (!str_contains($schema, $expected)) {
        throw new RuntimeException('Fresh installations must include dynamic UCP navigation: ' . $expected);
    }
}

echo "Installer schema contract passed.\n";
