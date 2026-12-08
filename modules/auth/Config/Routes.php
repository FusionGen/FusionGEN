<?php

namespace Modules\Auth\Config;

use CodeIgniter\Router\RouteCollection;
use FusionGen\Modules\Routes\ModuleRouteProvider;

final class Routes implements ModuleRouteProvider
{
    public function register(RouteCollection $routes): void
    {
        $options = ['filter' => 'permission:auth.view'];
        $routes->get('captcha/csrf', 'Modules\\Auth\\Controllers\\SessionCsrfController::token', ['as' => 'auth.csrf']);

        $routes->get(
            'login',
            'Modules\\Auth\\Controllers\\AuthController::getIndex',
            $options + ['as' => 'auth.login'],
        );
        $routes->post(
            'login',
            'Modules\\Auth\\Controllers\\AuthController::postSubmit',
            $options + ['as' => 'auth.login.submit'],
        );
        $routes->get(
            'login/captcha',
            'Modules\\Auth\\Controllers\\AuthController::getCaptcha',
            $options + ['as' => 'auth.login.captcha'],
        );
        $routes->get(
            'login/totp',
            'Modules\\Auth\\Controllers\\AuthController::getTotp',
            $options + ['as' => 'auth.login.totp'],
        );
        $routes->post(
            'login/totp',
            'Modules\\Auth\\Controllers\\AuthController::postTotp',
            $options + ['as' => 'auth.login.totp.submit'],
        );
        $routes->post(
            'logout',
            'Modules\\Auth\\Controllers\\AuthController::postLogout',
            $options + ['as' => 'auth.logout'],
        );
        $routes->get(
            'password-recovery',
            'Modules\\Auth\\Controllers\\PasswordRecoveryController::form',
            $options,
        );
        $routes->post(
            'password-recovery',
            'Modules\\Auth\\Controllers\\PasswordRecoveryController::requestReset',
            $options,
        );
        $routes->get(
            'password-recovery/captcha',
            'Modules\\Auth\\Controllers\\PasswordRecoveryController::captcha',
            $options,
        );
        $routes->get(
            'password-recovery/reset',
            'Modules\\Auth\\Controllers\\PasswordRecoveryController::resetForm',
            $options,
        );
        $routes->post(
            'password-recovery/reset',
            'Modules\\Auth\\Controllers\\PasswordRecoveryController::reset',
            $options,
        );
        $routes->post(
            'mail-queue/process',
            'Modules\\Auth\\Controllers\\MailQueueController::process',
            ['as' => 'mail.queue.process'],
        );
        $routes->post(
            'captcha/fusion/challenge',
            'Modules\\Auth\\Controllers\\FusionCaptchaController::challenge',
            $options + ['as' => 'captcha.fusion.challenge'],
        );
        $routes->post(
            'captcha/fusion/redeem',
            'Modules\\Auth\\Controllers\\FusionCaptchaController::redeem',
            $options + ['as' => 'captcha.fusion.redeem'],
        );
    }
}
