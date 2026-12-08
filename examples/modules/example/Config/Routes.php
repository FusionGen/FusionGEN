<?php

declare(strict_types=1);

namespace Modules\Example\Config;

use CodeIgniter\Router\RouteCollection;
use FusionGen\Modules\Routes\ModuleRouteProvider;

final class Routes implements ModuleRouteProvider
{
    public function register(RouteCollection $routes): void
    {
        $options = [
            'filter' => ['auth', 'permission:example.manage'],
        ];

        $routes->get(
            'example/admin',
            'Modules\\Example\\Controllers\\ExampleAdminController::index',
            $options + ['as' => 'example.admin.index'],
        );
        $routes->post(
            'example/admin',
            'Modules\\Example\\Controllers\\ExampleAdminController::save',
            $options + ['as' => 'example.admin.save'],
        );
    }
}
