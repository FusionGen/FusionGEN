<?php

declare(strict_types=1);

$controller = (string) file_get_contents(__DIR__ . '/../app/Controllers/InstallerController.php');
$routes = (string) file_get_contents(__DIR__ . '/../app/Config/Routes.php');
$finalizer = (string) file_get_contents(__DIR__ . '/../app/FusionGen/Installation/InstallationFinalizer.php');
$permissions = (string) file_get_contents(__DIR__ . '/../app/FusionGen/Installation/OwnerPermissionBootstrapper.php');
$authorization = (string) file_get_contents(__DIR__ . '/../app/FusionGen/Authorization/AuthorizationService.php');

foreach (['completeInstallation()', "'confirm' => 'required|in_list[finish]'", 'installationFinalizer()->finalize', 'validateData('] as $expected) {
    if (!str_contains($controller, $expected)) {
        throw new RuntimeException('Final installer step must use native CI4 validation and finalization: ' . $expected);
    }
}
foreach (["get('install/settings'", "post('install/settings'", "post('install/finish'"] as $expected) {
    if (!str_contains($routes, $expected)) {
        throw new RuntimeException('Installer settings/finalization route is missing: ' . $expected);
    }
}
foreach (['moduleManager->reconcile()', 'moduleManager->enable(', "themes->enable('default')", "themes->enable('admin')", 'ownerPermissions->grantAll(', 'state->markInstalled()'] as $expected) {
    if (!str_contains($finalizer, $expected)) {
        throw new RuntimeException('Installation finalization order is incomplete: ' . $expected);
    }
}
if (strpos($finalizer, 'state->markInstalled()') < strpos($finalizer, 'ownerPermissions->grantAll(')) {
    throw new RuntimeException('The installer lock must be created after owner permissions are granted.');
}
foreach (["->table('acl_group_permissions')", "'value' => 1", "['manifest']['permissions']"] as $expected) {
    if (!str_contains($permissions, $expected)) {
        throw new RuntimeException('Initial owner grants must come only from manifest permissions: ' . $expected);
    }
}
if (strpos($authorization, 'if ($definition === null)') > strpos($authorization, 'if ($principal->accountId === $this->ownerAccountId)')) {
    throw new RuntimeException('The owner must not receive unknown permissions.');
}

echo "Installer finalization contract passed.\n";
