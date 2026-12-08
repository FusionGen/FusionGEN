<?php

namespace FusionGen\Modules\Routes;

use CodeIgniter\Router\RouteCollection;

/**
 * The only supported contract for a module to add CI4 routes.
 *
 * A manifest names an implementing class; URLs never select module controllers.
 */
interface ModuleRouteProvider
{
    public function register(RouteCollection $routes): void;
}
