<?php

declare(strict_types=1);

use CodeIgniter\Router\Router;
use FusionGen\Modules\CurrentModuleResolver;

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../modules/register/Controllers/RegisterController.php';

$router = (new ReflectionClass(Router::class))->newInstanceWithoutConstructor();
$resolver = new CurrentModuleResolver($router, dirname(__DIR__) . '/modules');

foreach ([
    'Modules\\Register\\Controllers\\RegisterController',
    '\\Modules\\Register\\Controllers\\RegisterController',
    'Modules\\Register\\Controllers\\RegisterController::index',
] as $controller) {
    if ($resolver->slugForController($controller) !== 'register') {
        throw new RuntimeException('Native Register controller was not resolved: ' . $controller);
    }
}

foreach ([
    'App\\Controllers\\InstallerController',
    'RegisterController',
    'Modules\\Missing\\Controllers\\MissingController',
] as $controller) {
    if ($resolver->slugForController($controller) !== null) {
        throw new RuntimeException('Non-module controller was accepted: ' . $controller);
    }
}

echo 'Current module resolver contract passed.' . PHP_EOL;
