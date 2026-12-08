<?php

namespace Modules\Icon\Config;

use CodeIgniter\Router\RouteCollection;
use FusionGen\Modules\Routes\ModuleRouteProvider;

final class Routes implements ModuleRouteProvider
{
    public function register(RouteCollection $routes): void
    {
        $routes->get(
            'icon/get/(:num)/(:num)',
            'Modules\\Icon\\Controllers\\IconController::get/$1/$2',
            ['as' => 'icon.get', 'filter' => 'permission:icon.view'],
        );
    }
}
