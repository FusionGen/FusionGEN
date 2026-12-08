<?php

namespace Modules\Profile\Config;

use CodeIgniter\Router\RouteCollection;
use FusionGen\Modules\Routes\ModuleRouteProvider;

final class Routes implements ModuleRouteProvider
{
    public function register(RouteCollection $routes): void
    {
        $options = ['filter' => 'permission:profile.view'];

        $routes->get('profile', 'Modules\\Profile\\Controllers\\ProfileController::current', $options);
        $routes->get('profile/(:num)', 'Modules\\Profile\\Controllers\\ProfileController::show/$1', $options);
    }
}
