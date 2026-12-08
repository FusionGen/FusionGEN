<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Authorization\Permission;
use InvalidArgumentException;

/** Enforces one explicit module.permission capability on a CI4 route. */
final class PermissionFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (!is_array($arguments) || count($arguments) !== 1) {
            return service('response')->setStatusCode(500)->setBody('Invalid permission filter configuration.');
        }

        try {
            $permission = Permission::fromString($arguments[0]);
        } catch (InvalidArgumentException) {
            return service('response')->setStatusCode(500)->setBody('Invalid permission filter configuration.');
        }

        if (service('authorization')->isGranted($permission)) {
            return null;
        }
        if (service('identity')->current() === null) {
            return service('authenticationRequiredResponder')->respond($request);
        }

        return service('authorizationDeniedResponder')->respond($request);
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
