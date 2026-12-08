<?php

declare(strict_types=1);

namespace Modules\Levelup\Config;

use CodeIgniter\Router\RouteCollection;
use FusionGen\Modules\Routes\ModuleRouteProvider;

final class Routes implements ModuleRouteProvider
{
    public function register(RouteCollection $routes): void
    {
        $routes->get('levelup', 'Modules\\Levelup\\Controllers\\LevelupController::index', [
            'filter' => ['auth', 'permission:levelup.view'],
            'as' => 'levelup.index',
        ]);
        $routes->post('levelup/submit', 'Modules\\Levelup\\Controllers\\LevelupController::submit', [
            'filter' => ['auth', 'permission:levelup.use'],
            'as' => 'levelup.submit',
        ]);
    }
}
