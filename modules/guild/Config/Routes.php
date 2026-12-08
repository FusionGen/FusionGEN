<?php

namespace Modules\Guild\Config;

use CodeIgniter\Router\RouteCollection;
use FusionGen\Modules\Routes\ModuleRouteProvider;

final class Routes implements ModuleRouteProvider
{
    public function register(RouteCollection $routes): void
    {
        $routes->get(
            'guild/(:num)/(:num)',
            'Modules\\Guild\\Controllers\\GuildController::show/$1/$2',
            ['filter' => 'permission:guild.view', 'as' => 'guild.show'],
        );
    }
}
