<?php

namespace Modules\Item\Config;

use CodeIgniter\Router\RouteCollection;
use FusionGen\Modules\Routes\ModuleRouteProvider;

final class Routes implements ModuleRouteProvider
{
    public function register(RouteCollection $routes): void
    {
        $routes->get(
            'item/(:num)/(:num)',
            'Modules\\Item\\Controllers\\ItemController::show/$1/$2',
            ['as' => 'item.show', 'filter' => 'permission:item.view'],
        );
    }
}
