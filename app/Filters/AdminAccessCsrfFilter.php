<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\CSRF;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\Security\Exceptions\SecurityException;
use Modules\Admin\Controllers\AdminAccessController;

/** Keeps native CSRF enforcement; gives only the standalone PIN form a recovery response. */
final class AdminAccessCsrfFilter extends CSRF
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (!$request instanceof IncomingRequest || !$request->is('post')) {
            return parent::before($request, $arguments);
        }
        $router = service('router');
        if (
            ltrim((string) $router->controllerName(), '\\') !== AdminAccessController::class
            || $router->methodName() !== 'submit'
        ) {
            return parent::before($request, $arguments);
        }

        try {
            service('security')->verify($request);
        } catch (SecurityException) {
            // Never execute the controller with a stale/missing token, nor retain credentials.
            if (service('identity')->current() === null) {
                return service('authenticationRequiredResponder')->respond($request);
            }
            $response = service('response')
                ->setHeader('Cache-Control', 'private, no-store, max-age=0')
                ->setHeader('Pragma', 'no-cache');
            if ($request->isAJAX()) {
                return $response->setStatusCode(403)->setJSON([
                    'status' => 'csrf_expired',
                    'message' => (string) lang('Admin.adminPinCsrfExpired'),
                ]);
            }

            service('session')->setFlashdata('fusiongen.admin_access_csrf_expired', true);

            return $response->redirect(site_url('admin/access'));
        }

        return null;
    }
}
