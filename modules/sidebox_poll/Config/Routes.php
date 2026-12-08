<?php

declare(strict_types=1);

namespace Modules\SideboxPoll\Config;

use CodeIgniter\Router\RouteCollection;
use FusionGen\Modules\Routes\ModuleRouteProvider;

final class Routes implements ModuleRouteProvider
{
    public function register(RouteCollection $routes): void
    {
        $routes->get(
            'sidebox_poll/state',
            'Modules\\SideboxPoll\\Controllers\\PollController::state',
            ['filter' => 'permission:sidebox_poll.view'],
        );
        $routes->post(
            'sidebox_poll/vote',
            'Modules\\SideboxPoll\\Controllers\\PollController::vote',
            ['filter' => ['auth', 'permission:sidebox_poll.vote']],
        );
        $routes->get(
            'admin/polls',
            'Modules\\SideboxPoll\\Controllers\\PollAdminController::index',
            [
                'filter' => ['auth', 'permission:sidebox_poll.manage'],
                'as' => 'admin.sidebox_poll.index',
            ],
        );
        $routes->get(
            'admin/polls/new',
            'Modules\\SideboxPoll\\Controllers\\PollAdminController::createForm',
            [
                'filter' => ['auth', 'permission:sidebox_poll.create'],
                'as' => 'admin.sidebox_poll.new',
            ],
        );
        $routes->get(
            'admin/polls/(:num)/edit',
            'Modules\\SideboxPoll\\Controllers\\PollAdminController::editForm/$1',
            [
                'filter' => ['auth', 'permission:sidebox_poll.edit'],
                'as' => 'admin.sidebox_poll.edit',
            ],
        );
        $routes->post(
            'admin/polls',
            'Modules\\SideboxPoll\\Controllers\\PollAdminController::create',
            [
                'filter' => ['auth', 'permission:sidebox_poll.create'],
                'as' => 'admin.sidebox_poll.create',
            ],
        );
        $routes->post(
            'admin/polls/(:num)/lifecycle',
            'Modules\\SideboxPoll\\Controllers\\PollAdminController::updateLifecycle/$1',
            [
                'filter' => ['auth', 'permission:sidebox_poll.edit'],
                'as' => 'admin.sidebox_poll.lifecycle',
            ],
        );
        $routes->post(
            'admin/polls/(:num)/delete',
            'Modules\\SideboxPoll\\Controllers\\PollAdminController::delete/$1',
            [
                'filter' => ['auth', 'permission:sidebox_poll.delete'],
                'as' => 'admin.sidebox_poll.delete',
            ],
        );
    }
}
