<?php

declare(strict_types=1);

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Authorization\Permission;
use InvalidArgumentException;
use ReflectionClass;
use ReflectionNamedType;

/** Hides ACP routes from unauthorized users and enforces the personal PIN gate. */
final class AdminPinFilter implements FilterInterface
{
    private const ACCESS_CONTROLLER = 'Modules\\Admin\\Controllers\\AdminAccessController';

    /** @var array<class-string, bool> */
    private static array $administrativeControllers = [];

    public function before(RequestInterface $request, $arguments = null)
    {
        $controller = service('router')->controllerName();
        if (
            is_string($controller)
            && ltrim($controller, '\\') === self::ACCESS_CONTROLLER
        ) {
            // The controller validates the pending ACP permission itself. Running
            // the PIN gate again here would make the setup route unreachable.
            return null;
        }
        if (!$this->isAdministrativeController()) {
            return null;
        }
        $permissions = $this->permissions();
        if ($permissions === []) {
            log_message(
                'critical',
                'Administrative controller route has no permission filter: {controller}',
                ['controller' => (string) service('router')->controllerName()],
            );

            return $this->notFound($request);
        }

        $principal = service('identity')->current();
        if ($principal === null) {
            return service('authenticationRequiredResponder')->respond($request);
        }
        foreach ($permissions as $permission) {
            if (!service('authorization')->isGranted($permission)) {
                return $this->notFound($request);
            }
        }
        if (service('adminPinService')->isUnlocked($principal)) {
            return null;
        }

        $uri = $request->getUri();
        $returnPath = $uri->getPath();
        if ($uri->getQuery() !== '') {
            $returnPath .= '?' . $uri->getQuery();
        }
        service('adminAccessSession')->remember(
            $permissions[0]->id(),
            $returnPath,
        );
        $redirect = site_url('admin/access');
        $response = service('response')
            ->setStatusCode(401)
            ->setHeader('Cache-Control', 'private, no-store, max-age=0');
        if ($this->isAjax($request)) {
            return $response->setJSON([
                'status' => 'admin_pin_required',
                'redirect' => $redirect,
                'csrfHash' => csrf_hash(),
            ]);
        }

        return $response->redirect($redirect);
    }

    public function after(
        RequestInterface $request,
        ResponseInterface $response,
        $arguments = null,
    ): ?ResponseInterface {
        if ($this->isAdministrativeController()) {
            $response
                ->setHeader('Cache-Control', 'private, no-store, max-age=0')
                ->setHeader('Pragma', 'no-cache');

            return $response;
        }

        return null;
    }

    private function notFound(RequestInterface $request): ResponseInterface
    {
        $response = service('response')
            ->setStatusCode(404)
            ->setHeader('Cache-Control', 'private, no-store, max-age=0');
        if ($this->isAjax($request)) {
            return $response->setJSON([
                'status' => 'error',
                'errors' => ['page' => (string) lang('Error.404Long')],
                'csrfHash' => csrf_hash(),
            ]);
        }

        return $response->setBody(service('errorPageRenderer')->render(
            404,
            (string) lang('Error.404Title'),
            (string) lang('Error.404Title'),
            (string) lang('Error.404Long'),
            site_url('/'),
            (string) lang('Error.buttonHome'),
            $request->getLocale(),
        ));
    }

    private function isAjax(RequestInterface $request): bool
    {
        return strtolower($request->getHeaderLine('X-Requested-With'))
            === 'xmlhttprequest';
    }

    private function isAdministrativeController(): bool
    {
        $controller = service('router')->controllerName();
        if (!is_string($controller) || $controller === '') {
            return false;
        }
        if (array_key_exists($controller, self::$administrativeControllers)) {
            return self::$administrativeControllers[$controller];
        }
        if (str_ends_with($controller, 'AdminController')) {
            return self::$administrativeControllers[$controller] = true;
        }
        if (!class_exists($controller)) {
            return self::$administrativeControllers[$controller] = false;
        }

        $reflection = new ReflectionClass($controller);
        foreach ($reflection->getProperties() as $property) {
            $type = $property->getType();
            if (
                $type instanceof ReflectionNamedType
                && $type->getName()
                    === 'Modules\\Admin\\Services\\AdminPageRenderer'
            ) {
                return self::$administrativeControllers[$controller] = true;
            }
        }

        return self::$administrativeControllers[$controller] = false;
    }

    /** @return list<Permission> */
    private function permissions(): array
    {
        $permissions = [];
        foreach (service('router')->getFilters() as $filter) {
            if (!str_starts_with($filter, 'permission:')) {
                continue;
            }
            try {
                $permission = Permission::fromString(substr(
                    $filter,
                    strlen('permission:'),
                ));
            } catch (InvalidArgumentException) {
                continue;
            }
            $permissions[$permission->id()] = $permission;
        }

        return array_values($permissions);
    }
}
