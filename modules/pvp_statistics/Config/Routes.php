<?php

namespace Modules\PvpStatistics\Config;

use CodeIgniter\Router\RouteCollection;
use FusionGen\Modules\Routes\ModuleRouteProvider;

final class Routes implements ModuleRouteProvider
{
    public function register(RouteCollection $routes): void
    {
        $options = ['filter' => 'permission:pvp_statistics.view'];
        $routes->get('pvp_statistics', 'Modules\\PvpStatistics\\Controllers\\PvpStatisticsController::index', $options + ['as' => 'pvp_statistics.index']);
        $routes->get('pvp_statistics/(:num)', 'Modules\\PvpStatistics\\Controllers\\PvpStatisticsController::index/$1', $options + ['as' => 'pvp_statistics.realm']);
        $routes->get(
            'pvp_statistics/data/(:num)',
            'Modules\\PvpStatistics\\Controllers\\PvpStatisticsController::data/$1',
            $options + ['as' => 'pvp_statistics.data'],
        );
        $routes->get('pvp-statistics', 'Modules\\PvpStatistics\\Controllers\\PvpStatisticsController::index', $options + ['as' => 'pvp_statistics.index_alias']);
        $routes->get('pvp-statistics/(:num)', 'Modules\\PvpStatistics\\Controllers\\PvpStatisticsController::index/$1', $options + ['as' => 'pvp_statistics.realm_alias']);
    }
}
