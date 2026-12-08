<?php

declare(strict_types=1);

namespace Modules\Gm\Config;

use CodeIgniter\Router\RouteCollection;
use FusionGen\Modules\Routes\ModuleRouteProvider;

final class Routes implements ModuleRouteProvider
{
    public function register(RouteCollection $routes): void
    {
        $routes->get('gm', 'Modules\\Gm\\Controllers\\GmController::index', [
            'filter' => ['auth', 'permission:gm.view'],
            'as' => 'gm.index',
        ]);
        $routes->get('gm/tickets', 'Modules\\Gm\\Controllers\\TicketController::index', [
            'filter' => ['auth', 'permission:gm.view_tickets'],
            'as' => 'gm.tickets.index',
        ]);
        $routes->get('gm/tickets/(:num)/(:num)', 'Modules\\Gm\\Controllers\\TicketController::view/$1/$2', [
            'filter' => ['auth', 'permission:gm.view_tickets'],
            'as' => 'gm.tickets.view',
        ]);
        $this->post(
            $routes,
            'gm/tickets/(:num)/(:num)/answer',
            'TicketController::answer/$1/$2',
            'manage_tickets',
            'gm.tickets.answer',
        );
        $this->post(
            $routes,
            'gm/tickets/(:num)/(:num)/close',
            'TicketController::close/$1/$2',
            'manage_tickets',
            'gm.tickets.close',
        );
        $this->post(
            $routes,
            'gm/tickets/(:num)/(:num)/unstuck',
            'TicketController::unstuck/$1/$2',
            'manage_tickets',
            'gm.tickets.unstuck',
        );
        $this->post(
            $routes,
            'gm/tickets/(:num)/kick',
            'TicketController::kick/$1',
            'manage_tickets',
            'gm.tickets.kick',
        );

        $routes->get('gm/bans', 'Modules\\Gm\\Controllers\\BanController::index', [
            'filter' => ['auth', 'permission:gm.view_bans'],
            'as' => 'gm.bans.index',
        ]);
        $this->post($routes, 'gm/bans/accounts', 'BanController::banAccount', 'manage_bans', 'gm.bans.account');
        $this->post(
            $routes,
            'gm/bans/accounts/(:num)/unban',
            'BanController::unbanAccount/$1',
            'manage_bans',
            'gm.bans.account.unban',
        );
        $this->post($routes, 'gm/bans/ip', 'BanController::banIp', 'manage_bans', 'gm.bans.ip');
    }

    private function post(
        RouteCollection $routes,
        string $path,
        string $action,
        string $permission,
        string $name,
    ): void {
        $routes->post($path, 'Modules\\Gm\\Controllers\\' . $action, [
            'filter' => ['auth', 'permission:gm.' . $permission],
            'as' => $name,
        ]);
    }
}
