<?php

namespace Modules\Online\Config;

use CodeIgniter\Router\RouteCollection;
use FusionGen\Modules\Routes\ModuleRouteProvider;

final class Routes implements ModuleRouteProvider
{
    public function register(RouteCollection $routes): void
    {
        $options = ['filter' => 'permission:online.view'];
        $routes->get('online', 'Modules\\Online\\Controllers\\OnlineController::index', $options + ['as' => 'online.index']);
        $routes->get(
            'online/realm/(:num)',
            'Modules\\Online\\Controllers\\OnlineController::realm/$1',
            $options + ['as' => 'online.realm'],
        );
        $routes->get('online/refresh', 'Modules\\Online\\Controllers\\OnlineController::refresh', $options + ['as' => 'online.refresh']);
        $routes->get('online/online_refresh', 'Modules\\Online\\Controllers\\OnlineController::refresh', $options + ['as' => 'online.refresh_legacy_url']);
    }
}
