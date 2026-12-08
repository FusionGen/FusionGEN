<?php

declare(strict_types=1);

namespace Modules\SideboxSpotlight\Config;

use CodeIgniter\Router\RouteCollection;
use FusionGen\Modules\Routes\ModuleRouteProvider;

final class Routes implements ModuleRouteProvider
{
    public function register(RouteCollection $routes): void
    {
        $routes->get(
            'sidebox_spotlight/admin',
            'Modules\\SideboxSpotlight\\Controllers\\SpotlightAdminController::index',
            [
                'filter' => ['auth', 'permission:sidebox_spotlight.view_admin'],
                'as' => 'sidebox_spotlight.admin.index',
            ],
        );
        $routes->get(
            'sidebox_spotlight/admin/new',
            'Modules\\SideboxSpotlight\\Controllers\\SpotlightAdminController::createForm',
            [
                'filter' => ['auth', 'permission:sidebox_spotlight.add'],
                'as' => 'sidebox_spotlight.admin.create_form',
            ],
        );
        $routes->post(
            'sidebox_spotlight/admin',
            'Modules\\SideboxSpotlight\\Controllers\\SpotlightAdminController::create',
            [
                'filter' => ['auth', 'permission:sidebox_spotlight.add', 'audit:sidebox_spotlight'],
                'as' => 'sidebox_spotlight.admin.create',
            ],
        );
        $routes->get(
            'sidebox_spotlight/admin/(:num)',
            'Modules\\SideboxSpotlight\\Controllers\\SpotlightAdminController::editForm/$1',
            [
                'filter' => ['auth', 'permission:sidebox_spotlight.edit'],
                'as' => 'sidebox_spotlight.admin.edit_form',
            ],
        );
        $routes->post(
            'sidebox_spotlight/admin/(:num)',
            'Modules\\SideboxSpotlight\\Controllers\\SpotlightAdminController::update/$1',
            [
                'filter' => ['auth', 'permission:sidebox_spotlight.edit', 'audit:sidebox_spotlight'],
                'as' => 'sidebox_spotlight.admin.update',
            ],
        );
        $routes->post(
            'sidebox_spotlight/admin/(:num)/move',
            'Modules\\SideboxSpotlight\\Controllers\\SpotlightAdminController::move/$1',
            [
                'filter' => ['auth', 'permission:sidebox_spotlight.edit', 'audit:sidebox_spotlight'],
                'as' => 'sidebox_spotlight.admin.move',
            ],
        );
        $routes->post(
            'sidebox_spotlight/admin/(:num)/delete',
            'Modules\\SideboxSpotlight\\Controllers\\SpotlightAdminController::delete/$1',
            [
                'filter' => ['auth', 'permission:sidebox_spotlight.remove', 'audit:sidebox_spotlight'],
                'as' => 'sidebox_spotlight.admin.delete',
            ],
        );
    }
}
