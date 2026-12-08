<?php

namespace Modules\Vote\Config;

use CodeIgniter\Router\RouteCollection;
use FusionGen\Modules\Routes\ModuleRouteProvider;

final class Routes implements ModuleRouteProvider
{
    public function register(RouteCollection $routes): void
    {
        $public = ['filter' => ['auth', 'permission:vote.view']];
        $routes->get(
            'vote',
            'Modules\\Vote\\Controllers\\VoteController::index',
            $public + ['as' => 'vote.index'],
        );
        $routes->post(
            'vote/site',
            'Modules\\Vote\\Controllers\\VoteController::site',
            $public + ['as' => 'vote.site'],
        );

        // Machine callbacks authenticate the provider source before crediting anything.
        $routes->match(
            ['GET', 'POST'],
            'vote/callback/(:segment)/(:segment)',
            'Modules\\Vote\\Controllers\\CallbackController::receive/$1/$2',
            ['as' => 'vote.callback'],
        );

        $this->adminRoute(
            $routes,
            'GET',
            'vote/admin',
            'index',
            'view_admin',
            'vote.admin.index',
        );
        $this->adminRoute(
            $routes,
            'GET',
            'vote/admin/new',
            'createForm',
            'create',
            'vote.admin.create_form',
        );
        $this->adminRoute(
            $routes,
            'GET',
            'vote/admin/(:num)',
            'editForm/$1',
            'edit',
            'vote.admin.edit',
        );
        $this->adminRoute(
            $routes,
            'POST',
            'vote/admin',
            'create',
            'create',
            'vote.admin.create',
        );
        $this->adminRoute(
            $routes,
            'POST',
            'vote/admin/(:num)',
            'update/$1',
            'edit',
            'vote.admin.update',
        );
        $this->adminRoute(
            $routes,
            'POST',
            'vote/admin/(:num)/delete',
            'delete/$1',
            'delete',
            'vote.admin.delete',
        );
        $this->adminRoute(
            $routes,
            'POST',
            'vote/admin/autofill',
            'autofill',
            'create',
            'vote.admin.autofill',
        );
    }

    private function adminRoute(
        RouteCollection $routes,
        string $verb,
        string $path,
        string $method,
        string $permission,
        string $name,
    ): void
    {
        $routes->match(
            [$verb],
            $path,
            'Modules\\Vote\\Controllers\\VoteAdminController::' . $method,
            [
                'filter' => ['auth', 'permission:vote.' . $permission],
                'as' => $name,
            ],
        );
    }
}
