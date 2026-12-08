<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Cookie;
use FusionGen\Audit\AccountActivityEvent;
use Throwable;

/** Bridges the optional Auth module into the global pre-authorization lifecycle. */
final class RememberMeFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (!$request instanceof IncomingRequest || !service('installationState')->isInstalled()) {
            return null;
        }

        $securityPath = ROOTPATH . 'modules' . DIRECTORY_SEPARATOR . 'auth'
            . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'Security.php';
        if (!is_file($securityPath)) {
            return null;
        }

        try {
            /** @var mixed $security */
            $security = require $securityPath;
            if (!is_array($security)) {
                return null;
            }
            $cookieName = is_string($security['remember_me_cookie'] ?? null)
                ? $security['remember_me_cookie']
                : 'fusiongen_remember';
            if (!preg_match('/^[A-Za-z0-9_-]{1,40}$/D', $cookieName)) {
                return null;
            }

            $login = module_service('auth', 'login');
            if ($login->hasPendingTotp()) {
                return $this->totpResponse($request);
            }

            $cookie = $request->getCookie($cookieName);
            if (!is_string($cookie) || $cookie === '') {
                return null;
            }
            if (($security['remember_me_enabled'] ?? true) !== true) {
                $this->expireCookie($cookieName);

                return null;
            }

            $restored = module_service('auth', 'rememberMe')->restore(
                $cookie,
                service('response'),
            );
            if ($restored && $login->hasPendingTotp()) {
                return $this->totpResponse($request);
            }
            if ($restored) {
                $principal = service('identity')->current();
                if ($principal !== null) {
                    service('accountActivityLogger')->record(
                        $principal->accountId,
                        AccountActivityEvent::SignedIn,
                        $request->getIPAddress(),
                    );
                }
            }
        } catch (Throwable $exception) {
            if (isset($cookieName) && is_string($cookieName)) {
                $this->expireCookie($cookieName);
            }
            log_message('warning', 'Persistent sign-in failed closed: {message}', [
                'message' => $exception->getMessage(),
            ]);
        }

        return null;
    }

    public function after(
        RequestInterface $request,
        ResponseInterface $response,
        $arguments = null,
    ) {
        return null;
    }

    private function expireCookie(string $cookieName): void
    {
        $cookies = config(Cookie::class);
        service('response')->deleteCookie(
            $cookieName,
            $cookies->domain,
            $cookies->path,
            $cookies->prefix,
        );
    }

    private function totpResponse(IncomingRequest $request): ?ResponseInterface
    {
        $path = trim($request->getUri()->getPath(), '/');
        if ($path === 'login/totp' || $path === 'logout') {
            return null;
        }

        $redirect = site_url('login/totp');
        if ($request->isAJAX()) {
            return service('response')->setStatusCode(403)->setJSON([
                'errors' => ['totp' => (string) lang('Auth.totpRequired')],
                'redirect' => $redirect,
                'csrfHash' => csrf_hash(),
            ]);
        }

        return service('response')->redirect($redirect);
    }
}
