<?php

namespace FusionGen\Modules;

use CodeIgniter\Router\Router;
use ReflectionClass;

/** Resolves the executing native module from its canonical controller file. */
final class CurrentModuleResolver
{
    public function __construct(
        private readonly Router $router,
        private readonly string $moduleRoot,
    ) {
    }

    public function slug(): ?string
    {
        $handlers = [$this->router->controllerName()];
        $matchedRoute = $this->router->getMatchedRoute();
        if (is_array($matchedRoute)) {
            $handlers[] = $matchedRoute[1] ?? null;
        }

        foreach ($handlers as $handler) {
            if (!is_string($handler)) {
                continue;
            }
            $slug = $this->slugForController($handler);
            if ($slug !== null) {
                return $slug;
            }
        }

        return null;
    }

    public function slugForController(string $handler): ?string
    {
        $controller = ltrim(explode('::', trim($handler), 2)[0], '\\');
        if (!str_starts_with($controller, 'Modules\\') || !class_exists($controller)) {
            return null;
        }

        $root = realpath($this->moduleRoot);
        $file = (new ReflectionClass($controller))->getFileName();
        $file = is_string($file) ? realpath($file) : false;
        if ($root === false || $file === false || !$this->inside($file, $root)) {
            return null;
        }

        $relative = substr($file, strlen($root) + 1);
        $segments = explode(DIRECTORY_SEPARATOR, $relative);
        $slug = $segments[0] ?? '';
        if (
            count($segments) < 3
            || $segments[1] !== 'Controllers'
            || preg_match('/^[a-z][a-z0-9_-]*$/', $slug) !== 1
        ) {
            return null;
        }

        return $slug;
    }

    private function inside(string $file, string $root): bool
    {
        $prefix = $root . DIRECTORY_SEPARATOR;

        return DIRECTORY_SEPARATOR === '\\'
            ? strncasecmp($file, $prefix, strlen($prefix)) === 0
            : str_starts_with($file, $prefix);
    }
}
