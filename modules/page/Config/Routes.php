<?php

namespace Modules\Page\Config;

use CodeIgniter\Router\RouteCollection;
use FusionGen\Modules\Routes\ModuleRouteProvider;

final class Routes implements ModuleRouteProvider
{
    public function register(RouteCollection $routes): void
    {
        $routes->get('page/admin', 'Modules\\Page\\Controllers\\PageAdminController::index', ['filter' => ['auth', 'permission:page.manage'], 'as' => 'page.admin.index']);
        $routes->get('page/admin/new', 'Modules\\Page\\Controllers\\PageAdminController::createForm', ['filter' => ['auth', 'permission:page.create'], 'as' => 'page.admin.create_form']);
        $routes->post('page/admin', 'Modules\\Page\\Controllers\\PageAdminController::create', ['filter' => ['auth', 'permission:page.create'], 'as' => 'page.admin.create']);
        $routes->get('page/admin/(:num)', 'Modules\\Page\\Controllers\\PageAdminController::editForm/$1', ['filter' => ['auth', 'permission:page.edit'], 'as' => 'page.admin.edit_form']);
        $routes->post('page/admin/(:num)', 'Modules\\Page\\Controllers\\PageAdminController::update/$1', ['filter' => ['auth', 'permission:page.edit'], 'as' => 'page.admin.update']);
        $routes->post('page/admin/(:num)/delete', 'Modules\\Page\\Controllers\\PageAdminController::delete/$1', ['filter' => ['auth', 'permission:page.delete'], 'as' => 'page.admin.delete']);
        $routes->get('page/(:segment)', 'Modules\\Page\\Controllers\\PageController::show/$1', ['filter' => 'permission:page.view', 'as' => 'page.show']);
    }
}
