<?php

declare(strict_types=1);

namespace Modules\Changelog\Config;

use CodeIgniter\Router\RouteCollection;
use FusionGen\Modules\Routes\ModuleRouteProvider;

final class Routes implements ModuleRouteProvider
{
    public function register(RouteCollection $routes): void
    {
        $routes->get(
            'changelog',
            'Modules\\Changelog\\Controllers\\ChangelogController::index',
            ['filter' => 'permission:changelog.view', 'as' => 'changelog.index'],
        );
        $routes->post(
            'changelog/categories',
            'Modules\\Changelog\\Controllers\\ChangelogController::createCategory',
            [
                'filter' => ['auth', 'permission:changelog.add_category'],
                'as' => 'changelog.categories.create',
            ],
        );
        $routes->post(
            'changelog/changes',
            'Modules\\Changelog\\Controllers\\ChangelogController::createChange',
            [
                'filter' => ['auth', 'permission:changelog.add_change'],
                'as' => 'changelog.changes.create',
            ],
        );
        $admin = ['filter' => ['auth', 'permission:changelog.view_admin']];
        $routes->get(
            'changelog/admin',
            'Modules\\Changelog\\Controllers\\ChangelogAdminController::index',
            $admin + ['as' => 'changelog.admin.index'],
        );
        $routes->get(
            'changelog/admin/categories/new',
            'Modules\\Changelog\\Controllers\\ChangelogAdminController::categoryCreateForm',
            [
                'filter' => ['auth', 'permission:changelog.add_category'],
                'as' => 'changelog.admin.categories.new',
            ],
        );
        $routes->get(
            'changelog/admin/categories/(:num)/edit',
            'Modules\\Changelog\\Controllers\\ChangelogAdminController::categoryEditForm/$1',
            [
                'filter' => ['auth', 'permission:changelog.edit_category'],
                'as' => 'changelog.admin.categories.edit',
            ],
        );
        $routes->post(
            'changelog/admin/categories',
            'Modules\\Changelog\\Controllers\\ChangelogAdminController::createCategory',
            [
                'filter' => ['auth', 'permission:changelog.add_category'],
                'as' => 'changelog.admin.categories.create',
            ],
        );
        $routes->post(
            'changelog/admin/categories/(:num)',
            'Modules\\Changelog\\Controllers\\ChangelogAdminController::updateCategory/$1',
            [
                'filter' => ['auth', 'permission:changelog.edit_category'],
                'as' => 'changelog.admin.categories.update',
            ],
        );
        $routes->post(
            'changelog/admin/categories/(:num)/delete',
            'Modules\\Changelog\\Controllers\\ChangelogAdminController::deleteCategory/$1',
            [
                'filter' => ['auth', 'permission:changelog.delete_category'],
                'as' => 'changelog.admin.categories.delete',
            ],
        );
        $routes->get(
            'changelog/admin/changes/new',
            'Modules\\Changelog\\Controllers\\ChangelogAdminController::changeCreateForm',
            [
                'filter' => ['auth', 'permission:changelog.add_change'],
                'as' => 'changelog.admin.changes.new',
            ],
        );
        $routes->get(
            'changelog/admin/changes/(:num)/edit',
            'Modules\\Changelog\\Controllers\\ChangelogAdminController::changeEditForm/$1',
            [
                'filter' => ['auth', 'permission:changelog.edit_change'],
                'as' => 'changelog.admin.changes.edit',
            ],
        );
        $routes->post(
            'changelog/admin/changes',
            'Modules\\Changelog\\Controllers\\ChangelogAdminController::createChange',
            [
                'filter' => ['auth', 'permission:changelog.add_change'],
                'as' => 'changelog.admin.changes.create',
            ],
        );
        $routes->post(
            'changelog/admin/changes/(:num)',
            'Modules\\Changelog\\Controllers\\ChangelogAdminController::updateChange/$1',
            [
                'filter' => ['auth', 'permission:changelog.edit_change'],
                'as' => 'changelog.admin.changes.update',
            ],
        );
        $routes->post(
            'changelog/admin/changes/(:num)/delete',
            'Modules\\Changelog\\Controllers\\ChangelogAdminController::deleteChange/$1',
            [
                'filter' => ['auth', 'permission:changelog.delete_change'],
                'as' => 'changelog.admin.changes.delete',
            ],
        );
    }
}
