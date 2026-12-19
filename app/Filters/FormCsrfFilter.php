<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\CSRF;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\Security\Exceptions\SecurityException;
use Modules\Auth\Controllers\AuthController;
use Modules\Auth\Controllers\FusionCaptchaController;
use Modules\Auth\Controllers\PasswordRecoveryController;
use Modules\Register\Controllers\RegisterController;
use Modules\Ucp\Controllers\SettingsController;
use Modules\Vote\Controllers\VoteController;

/** Explicit recovery responses only for allowlisted, pre-controller AJAX rejections. */
final class FormCsrfFilter extends CSRF
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (!$request instanceof IncomingRequest || !$request->is('post') || !$request->isAJAX()) {
            return (new AdminAccessCsrfFilter())->before($request, $arguments);
        }
        $methods = [
            AuthController::class => ['postSubmit'],
            RegisterController::class => ['submit', 'checkUsername', 'checkEmail'],
            FusionCaptchaController::class => ['challenge', 'redeem'],
            PasswordRecoveryController::class => ['requestReset'],
            SettingsController::class => ['updateProfile', 'updatePassword', 'deleteAccount'],
            VoteController::class => ['site'],
        ];
        $router = service('router');
        $controller = ltrim((string) $router->controllerName(), '\\');
        if (in_array($router->methodName(), $methods[$controller] ?? [], true)) {
            try {
                return parent::before($request, $arguments);
            } catch (SecurityException) {
                // The controller has not run: no account mutation or token redemption occurred.
                return service('response')->setHeader('Cache-Control', 'private, no-store, max-age=0')
                    ->setHeader('Pragma', 'no-cache')->setStatusCode(403)->setJSON([
                        'error' => 'csrf_expired', 'csrfName' => csrf_token(), 'csrfHash' => csrf_hash(),
                    ]);
            }
        }

        // Preserve the PIN-specific recovery flow and native rejection everywhere else.
        return (new AdminAccessCsrfFilter())->before($request, $arguments);
    }
}
