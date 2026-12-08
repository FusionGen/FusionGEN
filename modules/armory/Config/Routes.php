<?php

namespace Modules\Armory\Config;

use CodeIgniter\Router\RouteCollection;
use FusionGen\Modules\Routes\ModuleRouteProvider;

final class Routes implements ModuleRouteProvider
{
    public function register(RouteCollection $routes): void
    {
        $options = ['filter' => 'permission:armory.view'];

        $routes->get('armory', 'Modules\\Armory\\Controllers\\ArmoryController::index', $options);
        $routes->get('armory/search', 'Modules\\Armory\\Controllers\\ArmoryController::search', $options);
    }
}
