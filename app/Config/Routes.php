<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

if (!service('installationState')->isInstalled()) {
    $routes->get('/', 'InstallerController::index');
    $routes->get('install', 'InstallerController::index');
    $routes->get('install/database', 'InstallerController::databaseForm');
    $routes->post('install/database', 'InstallerController::database');
    $routes->get('install/upgrade', 'InstallerController::upgradeForm');
    $routes->post('install/upgrade/start', 'InstallerController::startUpgrade');
    $routes->post('install/upgrade/step', 'InstallerController::advanceUpgrade');
    $routes->post('install/upgrade/activate', 'InstallerController::activateUpgrade');
    $routes->get('install/schema', 'InstallerController::schema');
    $routes->post('install/schema', 'InstallerController::initializeSchema');
    $routes->get('install/realms', 'InstallerController::realms');
    $routes->post('install/realms', 'InstallerController::saveRealm');
    $routes->post(
        'install/realms/detect-emulator',
        'InstallerController::detectAuthenticationSchema',
    );
    $routes->get('install/settings', 'InstallerController::settings');
    $routes->post('install/settings', 'InstallerController::saveSettings');
    $routes->get('install/owner', 'InstallerController::owner');
    $routes->post('install/owner', 'InstallerController::saveOwner');
    $routes->get('install/finish', 'InstallerController::finish');
    $routes->post('install/finish', 'InstallerController::completeInstallation');

    return;
}

// Theme language files are CI4 language resources, not runtime PHP extensions.
// Register their safe roots before a controller or Smarty template resolves lang().
service('themeLanguageAutoloader')->registerEnabled();
// Enabled modules and essential boot modules register their own routes.
service('moduleAutoloader')->registerEnabled();
service('moduleRouteRegistrar')->registerEnabled($routes);
$routes->set404Override(
    'Modules\\Errors\\Controllers\\ErrorController::redirectNotFound',
);
