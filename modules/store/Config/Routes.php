<?php

namespace Modules\Store\Config;

use CodeIgniter\Router\RouteCollection;
use FusionGen\Modules\Routes\ModuleRouteProvider;

final class Routes implements ModuleRouteProvider
{
    public function register(RouteCollection $routes): void
    {
        $public = ['filter' => ['auth', 'permission:store.view']];
        $routes->get('store', 'Modules\\Store\\Controllers\\StoreController::index', $public + ['as' => 'store.index']);
        $routes->post('store/checkout', 'Modules\\Store\\Controllers\\StoreController::checkout', $public + ['as' => 'store.checkout']);
        $routes->post('store/pay', 'Modules\\Store\\Controllers\\StoreController::pay', $public + ['as' => 'store.pay']);

        $routes->get('store/admin/items', 'Modules\\Store\\Controllers\\StoreItemAdminController::index', [
            'filter' => ['auth', 'permission:store.view_items'],
            'as' => 'store.admin.items',
        ]);
        $routes->get('store/admin/items/new', 'Modules\\Store\\Controllers\\StoreItemAdminController::createForm', [
            'filter' => ['auth', 'permission:store.add_items'],
            'as' => 'store.admin.items.new',
        ]);
        $routes->post('store/admin/items', 'Modules\\Store\\Controllers\\StoreItemAdminController::create', [
            'filter' => ['auth', 'permission:store.add_items'],
            'as' => 'store.admin.items.create',
        ]);
        $routes->get('store/admin/items/(:num)', 'Modules\\Store\\Controllers\\StoreItemAdminController::editForm/$1', [
            'filter' => ['auth', 'permission:store.edit_items'],
            'as' => 'store.admin.items.edit',
        ]);
        $routes->post('store/admin/items/(:num)', 'Modules\\Store\\Controllers\\StoreItemAdminController::update/$1', [
            'filter' => ['auth', 'permission:store.edit_items'],
            'as' => 'store.admin.items.update',
        ]);
        $routes->post('store/admin/items/(:num)/delete', 'Modules\\Store\\Controllers\\StoreItemAdminController::delete/$1', [
            'filter' => ['auth', 'permission:store.remove_items'],
            'as' => 'store.admin.items.delete',
        ]);
        $routes->get('store/admin/groups/new', 'Modules\\Store\\Controllers\\StoreItemAdminController::groupCreateForm', [
            'filter' => ['auth', 'permission:store.add_groups'],
            'as' => 'store.admin.groups.new',
        ]);
        $routes->post('store/admin/groups', 'Modules\\Store\\Controllers\\StoreItemAdminController::createGroup', [
            'filter' => ['auth', 'permission:store.add_groups'],
            'as' => 'store.admin.groups.create',
        ]);
        $routes->get('store/admin/groups/(:num)', 'Modules\\Store\\Controllers\\StoreItemAdminController::groupEditForm/$1', [
            'filter' => ['auth', 'permission:store.edit_groups'],
            'as' => 'store.admin.groups.edit',
        ]);
        $routes->post('store/admin/groups/(:num)', 'Modules\\Store\\Controllers\\StoreItemAdminController::updateGroup/$1', [
            'filter' => ['auth', 'permission:store.edit_groups'],
            'as' => 'store.admin.groups.update',
        ]);
        $routes->post('store/admin/groups/(:num)/delete', 'Modules\\Store\\Controllers\\StoreItemAdminController::deleteGroup/$1', [
            'filter' => ['auth', 'permission:store.remove_groups', 'permission:store.remove_items'],
            'as' => 'store.admin.groups.delete',
        ]);
        $routes->get('store/admin/orders', 'Modules\\Store\\Controllers\\StoreOrderAdminController::index', [
            'filter' => ['auth', 'permission:store.view_orders'],
            'as' => 'store.admin.orders',
        ]);
        $routes->post('store/admin/orders/(:num)/refund', 'Modules\\Store\\Controllers\\StoreOrderAdminController::refund/$1', [
            'filter' => ['auth', 'permission:store.refund_orders'],
            'as' => 'store.admin.orders.refund',
        ]);
    }
}
