<?php

declare(strict_types=1);

namespace Modules\SideboxShoutbox\Config;

use CodeIgniter\Router\RouteCollection;
use FusionGen\Modules\Routes\ModuleRouteProvider;

final class Routes implements ModuleRouteProvider
{
    public function register(RouteCollection $routes): void
    {
        $routes->get(
            'sidebox_shoutbox/messages',
            'Modules\\SideboxShoutbox\\Controllers\\ShoutboxController::messages',
            ['filter' => 'permission:sidebox_shoutbox.view'],
        );
        $routes->post(
            'sidebox_shoutbox/submit',
            'Modules\\SideboxShoutbox\\Controllers\\ShoutboxController::submit',
            ['filter' => ['auth', 'permission:sidebox_shoutbox.shout']],
        );
        $routes->post(
            'sidebox_shoutbox/delete/(:num)',
            'Modules\\SideboxShoutbox\\Controllers\\ShoutboxController::delete/$1',
            ['filter' => ['auth', 'permission:sidebox_shoutbox.removeShout']],
        );
    }
}
