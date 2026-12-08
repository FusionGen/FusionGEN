<?php

declare(strict_types=1);

namespace Modules\SideboxTop\Config;

use CodeIgniter\Router\RouteCollection;
use FusionGen\Modules\Routes\ModuleRouteProvider;

final class Routes implements ModuleRouteProvider
{
    public function register(RouteCollection $routes): void
    {
        $routes->get(
            'sidebox_top/realm/(:num)',
            'Modules\\SideboxTop\\Controllers\\TopController::realm/$1',
            [
                'as' => 'sidebox_top.realm',
                'filter' => 'permission:sidebox_top.view',
            ],
        );
    }
}
