<?php

declare(strict_types=1);

$root = dirname(__DIR__);
foreach (['ErrorController.php', 'MigrationStatusController.php'] as $controller) {
    if (is_file($root . '/app/Controllers/' . $controller)) {
        throw new RuntimeException('App-level migration scaffold must be removed: ' . $controller);
    }
}
$routes = (string) file_get_contents($root . '/app/Config/Routes.php');
$routing = (string) file_get_contents($root . '/app/Config/Routing.php');
$maintenance = (string) file_get_contents($root . '/app/Filters/MaintenanceFilter.php');
foreach (['migration-status', "get('health'", 'MigrationStatusController'] as $obsolete) {
    if (str_contains($routes . $routing . $maintenance, $obsolete)) {
        throw new RuntimeException('Obsolete migration scaffold remains: ' . $obsolete);
    }
}
if (!str_contains($routing, "defaultController = 'InstallerController'")) {
    throw new RuntimeException('The pre-install default controller must remain the installer.');
}

echo "Migration scaffold removal contract passed.\n";
