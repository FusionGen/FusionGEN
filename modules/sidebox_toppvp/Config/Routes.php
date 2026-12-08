<?php

namespace Modules\SideboxToppvp\Config;

use CodeIgniter\Router\RouteCollection;
use FusionGen\Modules\Routes\ModuleRouteProvider;

final class Routes implements ModuleRouteProvider
{
    public function register(RouteCollection $routes): void
    {
        $routes->get(
            'sidebox_toppvp/realm/(:num)',
            'Modules\\SideboxToppvp\\Controllers\\TopPvpController::realm/$1',
            [
                'as' => 'sidebox_toppvp.realm',
                'filter' => 'permission:sidebox_toppvp.view',
            ],
        );
    }
}
