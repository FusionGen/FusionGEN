<?php

namespace Modules\Character\Config;

use CodeIgniter\Router\RouteCollection;
use FusionGen\Modules\Routes\ModuleRouteProvider;

final class Routes implements ModuleRouteProvider
{
    public function register(RouteCollection $routes): void
    {
        $routes->get(
            'character/(:num)/(:segment)',
            'Modules\\Character\\Controllers\\CharacterController::show/$1/$2',
            ['filter' => 'permission:character.view', 'as' => 'character.show'],
        );
    }
}
