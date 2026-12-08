<?php

declare(strict_types=1);

namespace Modules\Recruitafriend\Config;

use CodeIgniter\Router\RouteCollection;
use FusionGen\Modules\Routes\ModuleRouteProvider;

final class Routes implements ModuleRouteProvider
{
    public function register(RouteCollection $routes): void
    {
        $routes->get(
            'recruitafriend',
            'Modules\\Recruitafriend\\Controllers\\RecruitafriendController::index',
            ['filter' => ['auth', 'permission:recruitafriend.view']],
        );
    }
}
