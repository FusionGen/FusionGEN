<?php

declare(strict_types=1);

$controller = (string) file_get_contents(__DIR__ . '/../app/Controllers/InstallerController.php');
$routes = (string) file_get_contents(__DIR__ . '/../app/Config/Routes.php');
$databaseTemplate = (string) file_get_contents(__DIR__ . '/../app/Views/install/database.tpl');

foreach (['validateData(', "'cms_hostname'", "'account_hostname'", 'DatabaseConnectionTester', 'ConnectionConfigurationWriter', 'guardNotInstalled'] as $expected) {
    if (!str_contains($controller, $expected)) {
        throw new RuntimeException('Native installer is missing required CI4 installer protection: ' . $expected);
    }
}
if (!str_contains($controller, '} catch (Throwable $exception) {')) {
    throw new RuntimeException('Installer finalization must convert every package-validation failure into a safe installer error.');
}
if (str_contains($controller, '$_POST') || str_contains($controller, 'MX_Controller') || str_contains($controller, 'die(')) {
    throw new RuntimeException('Native installer must not depend on CI3/MX request handling.');
}
foreach (["service('installationState')->isInstalled()", "get('install'", "post('install/database'", "get('install/realms'"] as $expected) {
    if (!str_contains($routes, $expected)) {
        throw new RuntimeException('Installer route is missing or not gated before normal module startup: ' . $expected);
    }
}
foreach (['{$csrfName}', '{$csrfHash}', '{foreach $connections as $prefix => $connection}', 'name="{$prefix}_hostname"'] as $expected) {
    if (!str_contains($databaseTemplate, $expected)) {
        throw new RuntimeException('Installer database form is missing CSRF or required CMS/Auth fields: ' . $expected);
    }
}

echo "Installer controller contract passed.\n";
