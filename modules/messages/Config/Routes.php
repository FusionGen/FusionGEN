<?php

declare(strict_types=1);

namespace Modules\Messages\Config;

use CodeIgniter\Router\RouteCollection;
use FusionGen\Modules\Routes\ModuleRouteProvider;

final class Routes implements ModuleRouteProvider
{
    public function register(RouteCollection $routes): void
    {
        $view = ['filter' => ['auth', 'permission:messages.view']];
        $compose = ['filter' => ['auth', 'permission:messages.compose']];
        $reply = ['filter' => ['auth', 'permission:messages.reply']];
        $delete = ['filter' => ['auth', 'permission:messages.delete']];

        $routes->get(
            'messages',
            'Modules\\Messages\\Controllers\\MessagesController::index',
            $view + ['as' => 'messages.index'],
        );
        $routes->get(
            'messages/inbox',
            'Modules\\Messages\\Controllers\\MessagesController::inbox',
            $view + ['as' => 'messages.inbox'],
        );
        $routes->get(
            'messages/sent',
            'Modules\\Messages\\Controllers\\MessagesController::sent',
            $view + ['as' => 'messages.sent'],
        );
        $routes->get(
            'messages/create',
            'Modules\\Messages\\Controllers\\MessagesController::compose',
            $compose + ['as' => 'messages.compose'],
        );
        $routes->get(
            'messages/create/(:segment)',
            'Modules\\Messages\\Controllers\\MessagesController::compose/$1',
            $compose + ['as' => 'messages.compose.recipient'],
        );
        $routes->post(
            'messages',
            'Modules\\Messages\\Controllers\\MessagesController::send',
            $compose + ['as' => 'messages.send'],
        );
        $routes->get(
            'messages/recipients',
            'Modules\\Messages\\Controllers\\MessagesController::recipients',
            $compose + ['as' => 'messages.recipients'],
        );
        $routes->get(
            'messages/read/(:num)',
            'Modules\\Messages\\Controllers\\MessagesController::read/$1',
            $view + ['as' => 'messages.read'],
        );
        $routes->post(
            'messages/read/(:num)/reply',
            'Modules\\Messages\\Controllers\\MessagesController::reply/$1',
            $reply + ['as' => 'messages.reply'],
        );
        $routes->post(
            'messages/(:num)/delete',
            'Modules\\Messages\\Controllers\\MessagesController::delete/$1',
            $delete + ['as' => 'messages.delete'],
        );
        $routes->post(
            'messages/clear',
            'Modules\\Messages\\Controllers\\MessagesController::clear',
            $delete + ['as' => 'messages.clear'],
        );
    }
}
