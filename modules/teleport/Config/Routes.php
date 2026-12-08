<?php

namespace Modules\Teleport\Config;

use CodeIgniter\Router\RouteCollection;
use FusionGen\Modules\Routes\ModuleRouteProvider;

final class Routes implements ModuleRouteProvider
{
    public function register(RouteCollection $routes): void
    {
        $public = ['filter' => ['auth', 'permission:teleport.view']];
        $routes->get('teleport', 'Modules\\Teleport\\Controllers\\TeleportController::index', $public + ['as' => 'teleport.index']);
        $routes->post('teleport/submit', 'Modules\\Teleport\\Controllers\\TeleportController::submit', $public + ['as' => 'teleport.submit']);

        $routes->get('teleport/admin', 'Modules\\Teleport\\Controllers\\TeleportAdminController::index', [
            'filter' => ['auth', 'permission:teleport.view_admin'],
            'as' => 'teleport.admin.index',
        ]);
        $routes->get('teleport/admin/new', 'Modules\\Teleport\\Controllers\\TeleportAdminController::createForm', [
            'filter' => ['auth', 'permission:teleport.add'],
            'as' => 'teleport.admin.create_form',
        ]);
        $routes->post('teleport/admin', 'Modules\\Teleport\\Controllers\\TeleportAdminController::create', [
            'filter' => ['auth', 'permission:teleport.add'],
            'as' => 'teleport.admin.create',
        ]);
        $routes->get('teleport/admin/(:num)', 'Modules\\Teleport\\Controllers\\TeleportAdminController::editForm/$1', [
            'filter' => ['auth', 'permission:teleport.edit'],
            'as' => 'teleport.admin.edit_form',
        ]);
        $routes->post('teleport/admin/(:num)', 'Modules\\Teleport\\Controllers\\TeleportAdminController::update/$1', [
            'filter' => ['auth', 'permission:teleport.edit'],
            'as' => 'teleport.admin.update',
        ]);
        $routes->post('teleport/admin/(:num)/delete', 'Modules\\Teleport\\Controllers\\TeleportAdminController::delete/$1', [
            'filter' => ['auth', 'permission:teleport.remove'],
            'as' => 'teleport.admin.delete',
        ]);
    }
}
