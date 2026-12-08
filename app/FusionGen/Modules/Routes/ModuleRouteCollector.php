<?php

declare(strict_types=1);

namespace FusionGen\Modules\Routes;

use CodeIgniter\Router\RouteCollection;

/** Collects normalized CI4 routes without loading the application's route files. */
final class ModuleRouteCollector extends RouteCollection
{
    /** @return list<array{verb: string, path: string, handler: string, options: array<string, mixed>}> */
    public function export(): array
    {
        $compiled = [];
        foreach ($this->routes as $verb => $routes) {
            foreach ($routes as $routeKey => $route) {
                $handler = $route['handler'] ?? null;
                $path = $route['from'] ?? null;
                $options = $this->routesOptions[$verb][$routeKey] ?? [];
                if (
                    !is_string($verb)
                    || !is_string($handler)
                    || !is_string($path)
                    || !is_array($options)
                    || !$this->isCacheSafe($options)
                ) {
                    throw new UncacheableModuleRoutesException(
                        'A module route contains runtime-only data and cannot be compiled.',
                    );
                }

                $compiled[] = [
                    'verb' => $verb,
                    'path' => $path,
                    'handler' => $handler,
                    'options' => $options,
                ];
            }
        }

        return $compiled;
    }

    private function isCacheSafe(mixed $value): bool
    {
        if ($value === null || is_scalar($value)) {
            return true;
        }
        if (!is_array($value)) {
            return false;
        }

        foreach ($value as $key => $item) {
            if ((!is_int($key) && !is_string($key)) || !$this->isCacheSafe($item)) {
                return false;
            }
        }

        return true;
    }
}
