<?php

namespace Modules\Errors\Config;

use CodeIgniter\Router\RouteCollection;
use FusionGen\Modules\Routes\ModuleRouteProvider;

final class Routes implements ModuleRouteProvider
{
    public function register(RouteCollection $routes): void
    {
        $routes->get(
            'errors',
            'Modules\\Errors\\Controllers\\ErrorController::index',
            ['as' => 'errors.not_found'],
        );
    }
}
