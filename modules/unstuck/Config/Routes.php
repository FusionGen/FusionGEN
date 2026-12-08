<?php

declare(strict_types=1);

namespace Modules\Unstuck\Config;

use CodeIgniter\Router\RouteCollection;
use FusionGen\Modules\Routes\ModuleRouteProvider;

final class Routes implements ModuleRouteProvider
{
    public function register(RouteCollection $routes): void
    {
        $routes->get('unstuck', 'Modules\\Unstuck\\Controllers\\UnstuckController::index', [
            'filter' => ['auth', 'permission:unstuck.view'],
            'as' => 'unstuck.index',
        ]);
        $routes->post('unstuck/submit', 'Modules\\Unstuck\\Controllers\\UnstuckController::submit', [
            'filter' => ['auth', 'permission:unstuck.use'],
            'as' => 'unstuck.submit',
        ]);
    }
}
