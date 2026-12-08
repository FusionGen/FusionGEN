<?php

namespace Modules\Register\Config;

use CodeIgniter\Router\RouteCollection;
use FusionGen\Modules\Routes\ModuleRouteProvider;

final class Routes implements ModuleRouteProvider
{
    public function register(RouteCollection $routes): void
    {
        $options = ['filter' => 'permission:register.view'];

        $routes->get(
            'register',
            'Modules\\Register\\Controllers\\RegisterController::index',
            $options + ['as' => 'register.index'],
        );
        $routes->post(
            'register',
            'Modules\\Register\\Controllers\\RegisterController::submit',
            $options + ['as' => 'register.submit'],
        );
        $routes->get(
            'register/captcha',
            'Modules\\Register\\Controllers\\RegisterController::captcha',
            $options + ['as' => 'register.captcha'],
        );
        $routes->post(
            'register/check/username',
            'Modules\\Register\\Controllers\\RegisterController::checkUsername',
            $options + ['as' => 'register.check.username'],
        );
        $routes->post(
            'register/check/email',
            'Modules\\Register\\Controllers\\RegisterController::checkEmail',
            $options + ['as' => 'register.check.email'],
        );
        $routes->get(
            'register/activate/(:segment)',
            'Modules\\Register\\Controllers\\RegisterController::activate/$1',
            $options + ['as' => 'register.activate'],
        );
        $routes->get(
            'register/success',
            'Modules\\Register\\Controllers\\RegisterController::success',
            $options + ['as' => 'register.success'],
        );
    }
}
