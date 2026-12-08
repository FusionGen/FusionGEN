<?php

namespace Modules\Tooltip\Config;

use CodeIgniter\Router\RouteCollection;
use FusionGen\Modules\Routes\ModuleRouteProvider;

final class Routes implements ModuleRouteProvider
{
    public function register(RouteCollection $routes): void
    {
        $routes->get(
            'tooltip/(:num)/(:num)',
            'Modules\\Tooltip\\Controllers\\TooltipController::index/$1/$2',
            ['as' => 'tooltip.item', 'filter' => 'permission:tooltip.view'],
        );
        $routes->get(
            'character-tooltip/(:num)/(:segment)',
            'Modules\\Tooltip\\Controllers\\TooltipController::character/$1/$2',
            ['as' => 'tooltip.character', 'filter' => 'permission:tooltip.view'],
        );
    }
}
