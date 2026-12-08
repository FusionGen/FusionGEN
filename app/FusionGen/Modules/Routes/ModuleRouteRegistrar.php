<?php

declare(strict_types=1);

namespace FusionGen\Modules\Routes;

use CodeIgniter\Autoloader\FileLocatorInterface;
use CodeIgniter\Cache\CacheInterface;
use CodeIgniter\CodeIgniter;
use CodeIgniter\Router\RouteCollection;
use Config\Modules as ModulesConfig;
use Config\Routing as RoutingConfig;
use DirectoryIterator;
use FusionGen\Modules\ModuleRuntimeRegistry;
use LogicException;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;
use Throwable;

/** Registers explicit module routes and opt-in convention endpoints for enabled modules. */
final class ModuleRouteRegistrar
{
    private const COMPILED_ROUTE_CACHE_FORMAT = 1;
    private const COMPILED_ROUTE_CACHE_KEY = 'module_compiled_routes_v4';
    private const COMPILED_ROUTE_CACHE_TTL = 86_400;
    private const DEVELOPMENT_SOURCE_VALIDATION_SECONDS = 5;
    private const PRODUCTION_SOURCE_VALIDATION_SECONDS = 300;

    /** @var array<string, string> */
    private const ROUTE_METHODS = [
        '*' => 'add',
        'GET' => 'get',
        'HEAD' => 'head',
        'POST' => 'post',
        'PATCH' => 'patch',
        'PUT' => 'put',
        'DELETE' => 'delete',
        'OPTIONS' => 'options',
        'CLI' => 'cli',
    ];

    public function __construct(
        private readonly ModuleRuntimeRegistry $runtime,
        private readonly CacheInterface $cache,
        private readonly FileLocatorInterface $locator,
        private readonly ModulesConfig $moduleConfig,
        private readonly RoutingConfig $routingConfig,
        private readonly string $signingKey,
        private readonly string $runtimeContext,
        private readonly string $requestPath,
    ) {
    }

    public function registerEnabled(RouteCollection $routes): void
    {
        $modules = $this->runtime->bootable();
        if ($modules === []) {
            return;
        }

        $moduleSignature = $this->moduleSignature($modules);
        $cached = $this->cachedRoutes($moduleSignature);
        if ($cached !== null && !$this->sourceValidationDue($cached['validatedAt'])) {
            $this->replayRoutes($routes, $cached['routes']);

            return;
        }

        $sourceSignature = $this->compiledRouteSignature($modules);
        if ($cached !== null && hash_equals($cached['sourceSignature'], $sourceSignature)) {
            $this->saveRoutes($moduleSignature, $sourceSignature, $cached['routes']);
            $this->replayRoutes($routes, $cached['routes']);

            return;
        }

        try {
            $compiled = $this->compileRoutes($modules);
        } catch (UncacheableModuleRoutesException $exception) {
            log_message('debug', 'Module routes are not cacheable: {message}', [
                'message' => $exception->getMessage(),
            ]);
            $this->registerLiveRoutes($routes, $modules);

            return;
        }

        $this->saveRoutes($moduleSignature, $sourceSignature, $compiled);
        $this->replayRoutes($routes, $compiled);
    }

    /**
     * @param list<array{slug: string, path: string, manifest: array<string, mixed>}> $modules
     */
    private function moduleSignature(array $modules): string
    {
        $parts = [
            'module-set-v1',
            CodeIgniter::CI_VERSION,
            $this->runtimeContext,
            $this->fileMetadataSignature(__FILE__),
            $this->fileMetadataSignature(__DIR__ . DIRECTORY_SEPARATOR . 'ModuleRouteCollector.php'),
        ];
        foreach ($modules as $module) {
            $parts[] = $module['slug'];
            $parts[] = hash('sha256', serialize($module['manifest']));
        }

        return hash('sha256', implode("\n", $parts));
    }

    private function sourceValidationDue(int $validatedAt): bool
    {
        if (
            $this->requestPath === 'admin/modules'
            || str_starts_with($this->requestPath, 'admin/modules/')
        ) {
            return true;
        }

        $interval = ENVIRONMENT === 'development'
            ? self::DEVELOPMENT_SOURCE_VALIDATION_SECONDS
            : self::PRODUCTION_SOURCE_VALIDATION_SECONDS;

        return $validatedAt < time() - $interval;
    }

    /**
     * @param list<array{slug: string, path: string, manifest: array<string, mixed>}> $modules
     * @return list<array{verb: string, path: string, handler: string, options: array<string, mixed>}>
     */
    private function compileRoutes(array $modules): array
    {
        $collector = new ModuleRouteCollector(
            $this->locator,
            $this->moduleConfig,
            $this->routingConfig,
        );
        $this->registerLiveRoutes($collector, $modules);
        $compiled = $collector->export();
        foreach ($compiled as $index => $route) {
            $reason = $this->invalidCompiledRouteReason($route);
            if ($reason !== null) {
                throw new UncacheableModuleRoutesException(sprintf(
                    'Module route %d cannot be compiled: %s',
                    $index,
                    $reason,
                ));
            }
        }

        return $compiled;
    }

    /**
     * @param list<array{slug: string, path: string, manifest: array<string, mixed>}> $modules
     */
    private function registerLiveRoutes(
        RouteCollection $routes,
        array $modules,
    ): void {
        foreach ($modules as $module) {
            $namespace = $this->namespaceFor($module['slug']);
            $this->registerProviderRoutes($routes, $module, $namespace);
            foreach ($this->discoverAutomaticRoutes(
                $module['slug'],
                $module['path'],
                $namespace,
            ) as $route) {
                $this->registerRoute($routes, $route);
            }
        }
    }

    /**
     * @param array{slug: string, path: string, manifest: array<string, mixed>} $module
     */
    private function registerProviderRoutes(
        RouteCollection $routes,
        array $module,
        string $namespace,
    ): void {
        if (!$this->hasRouteFile($module['path'])) {
            return;
        }

        $provider = $namespace . '\\Config\\Routes';
        if (!class_exists($provider) || !is_subclass_of($provider, ModuleRouteProvider::class)) {
            throw new LogicException(sprintf(
                'Enabled module "%s" must provide a %s.',
                $module['slug'],
                ModuleRouteProvider::class,
            ));
        }

        $routes->group(
            '',
            ['namespace' => ''],
            static function (RouteCollection $routes) use ($provider): void {
                (new $provider())->register($routes);
            },
        );
    }

    /**
     * @param list<array{slug: string, path: string, manifest: array<string, mixed>}> $modules
     */
    private function compiledRouteSignature(array $modules): string
    {
        $parts = [
            'module-compiled-routes-v1',
            CodeIgniter::CI_VERSION,
            $this->runtimeContext,
            $this->sourceSignature(__FILE__),
            $this->sourceSignature(__DIR__ . DIRECTORY_SEPARATOR . 'ModuleRouteCollector.php'),
        ];

        foreach ($modules as $module) {
            $slug = $module['slug'];
            $parts[] = $slug;
            $parts[] = hash('sha256', serialize($module['manifest']));

            $parts[] = 'Routes.php:' . $this->fileMetadataSignature(
                $module['path'] . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'Routes.php',
            );
            foreach ($this->phpFiles($module['path'], 'Controllers') as $file) {
                $parts[] = implode(':', [
                    'Controllers',
                    $file['name'],
                    (string) $file['size'],
                    (string) $file['modified'],
                    (string) $file['changed'],
                ]);
            }
        }

        return hash('sha256', implode("\n", $parts));
    }

    private function sourceSignature(string $path): string
    {
        try {
            $hash = hash_file('sha256', $path);
        } catch (Throwable) {
            $hash = false;
        }

        return is_string($hash) ? $hash : 'unreadable';
    }

    private function fileMetadataSignature(string $path): string
    {
        clearstatcache(true, $path);
        if (!is_file($path) || is_link($path)) {
            return 'missing';
        }

        try {
            $stat = stat($path);
        } catch (Throwable) {
            $stat = false;
        }
        if (!is_array($stat)) {
            return 'unreadable';
        }

        return implode(':', [
            (string) $stat['size'],
            (string) $stat['mtime'],
            (string) $stat['ctime'],
        ]);
    }

    /**
     * @return list<array{name: string, size: int, modified: int, changed: int}>
     */
    private function phpFiles(string $modulePath, string $directory): array
    {
        $moduleRoot = realpath($modulePath);
        $directoryPath = $modulePath . DIRECTORY_SEPARATOR . $directory;
        $resolvedDirectory = realpath($directoryPath);
        if (
            $moduleRoot === false
            || $resolvedDirectory === false
            || !is_dir($resolvedDirectory)
            || is_link($directoryPath)
            || !str_starts_with(
                $resolvedDirectory . DIRECTORY_SEPARATOR,
                $moduleRoot . DIRECTORY_SEPARATOR,
            )
        ) {
            return [];
        }

        $files = [];
        foreach (new DirectoryIterator($resolvedDirectory) as $file) {
            if ($file->isDot() || !$file->isFile() || $file->isLink() || $file->getExtension() !== 'php') {
                continue;
            }

            try {
                $files[] = [
                    'name' => $file->getFilename(),
                    'size' => $file->getSize(),
                    'modified' => $file->getMTime(),
                    'changed' => $file->getCTime(),
                ];
            } catch (Throwable) {
                continue;
            }
        }
        usort(
            $files,
            static fn (array $left, array $right): int => $left['name'] <=> $right['name'],
        );

        return $files;
    }

    /**
     * @return array{
     *     sourceSignature: string,
     *     validatedAt: int,
     *     routes: list<array{verb: string, path: string, handler: string, options: array<string, mixed>}>
     * }|null
     */
    private function cachedRoutes(string $moduleSignature): ?array
    {
        if (strlen($this->signingKey) < 32) {
            return null;
        }

        try {
            $cached = $this->cache->get($this->compiledRouteCacheKey());
        } catch (Throwable $exception) {
            log_message('warning', 'Compiled module route cache could not be read: {message}', [
                'message' => $exception->getMessage(),
            ]);

            return null;
        }

        if (
            !is_array($cached)
            || ($cached['version'] ?? null) !== self::COMPILED_ROUTE_CACHE_FORMAT
            || !is_array($cached['routes'] ?? null)
            || count($cached['routes']) > 4_096
            || !$this->authenticated($cached)
            || !is_string($cached['moduleSignature'] ?? null)
            || !hash_equals($moduleSignature, $cached['moduleSignature'])
            || !is_string($cached['sourceSignature'] ?? null)
            || preg_match('/^[a-f0-9]{64}$/D', $cached['sourceSignature']) !== 1
            || !is_int($cached['validatedAt'] ?? null)
            || $cached['validatedAt'] <= 0
        ) {
            return null;
        }

        return [
            'sourceSignature' => $cached['sourceSignature'],
            'validatedAt' => $cached['validatedAt'],
            'routes' => $cached['routes'],
        ];
    }

    /**
     * @param list<array{verb: string, path: string, handler: string, options: array<string, mixed>}> $routes
     */
    private function saveRoutes(
        string $moduleSignature,
        string $sourceSignature,
        array $routes,
    ): void
    {
        if (strlen($this->signingKey) < 32) {
            return;
        }

        $payload = [
            'version' => self::COMPILED_ROUTE_CACHE_FORMAT,
            'moduleSignature' => $moduleSignature,
            'sourceSignature' => $sourceSignature,
            'validatedAt' => time(),
            'routes' => $routes,
        ];
        $payload['authentication'] = $this->authentication($payload);

        try {
            $this->cache->save(
                $this->compiledRouteCacheKey(),
                $payload,
                self::COMPILED_ROUTE_CACHE_TTL,
            );
        } catch (Throwable $exception) {
            log_message('warning', 'Compiled module route cache could not be saved: {message}', [
                'message' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * @param list<array{verb: string, path: string, handler: string, options: array<string, mixed>}> $compiled
     */
    private function replayRoutes(RouteCollection $routes, array $compiled): void
    {
        foreach ($compiled as $route) {
            $this->registerRoute($routes, $route);
        }
    }

    /** @param array{verb: string, path: string, handler: string, options: array<string, mixed>} $route */
    private function registerRoute(RouteCollection $routes, array $route): void
    {
        $method = self::ROUTE_METHODS[$route['verb']] ?? null;
        if ($method === null) {
            throw new LogicException(sprintf(
                'Compiled module route uses unsupported verb "%s".',
                $route['verb'],
            ));
        }

        $routes->{$method}(
            $route['path'],
            $route['handler'],
            $route['options'],
        );
    }

    private function validCompiledRoutes(mixed $routes): bool
    {
        if (!is_array($routes) || count($routes) > 4_096) {
            return false;
        }

        foreach ($routes as $route) {
            if ($this->invalidCompiledRouteReason($route) !== null) {
                return false;
            }
        }

        return true;
    }

    private function invalidCompiledRouteReason(mixed $route): ?string
    {
        if (!is_array($route)) {
            return 'the route record is not an array';
        }
        if (!is_string($route['verb'] ?? null) || !array_key_exists($route['verb'], self::ROUTE_METHODS)) {
            return 'unsupported HTTP verb';
        }
        if (
            !is_string($route['path'] ?? null)
            || $route['path'] === ''
            || strlen($route['path']) > 2_048
            || preg_match('/[\x00-\x1F\x7F\\\\]/', $route['path']) === 1
        ) {
            return 'invalid route path';
        }
        if (
            !is_string($route['handler'] ?? null)
            || preg_match(
                '/^\\\\Modules\\\\[A-Za-z0-9\\\\]+::[A-Za-z_][A-Za-z0-9_]*(?:\/(?:\$[1-9][0-9]*|[A-Za-z0-9_-]+))*$/D',
                $route['handler'],
            ) !== 1
        ) {
            return 'invalid controller handler ' . var_export($route['handler'] ?? null, true);
        }
        if (!is_array($route['options'] ?? null) || !$this->cacheSafeValue($route['options'])) {
            return 'runtime-only route options';
        }

        return null;
    }

    private function cacheSafeValue(mixed $value): bool
    {
        if ($value === null || is_scalar($value)) {
            return true;
        }
        if (!is_array($value)) {
            return false;
        }

        foreach ($value as $key => $item) {
            if ((!is_int($key) && !is_string($key)) || !$this->cacheSafeValue($item)) {
                return false;
            }
        }

        return true;
    }

    /** @param array<string, mixed> $cached */
    private function authenticated(array $cached): bool
    {
        $authentication = $cached['authentication'] ?? null;
        if (!is_string($authentication) || preg_match('/^[a-f0-9]{64}$/D', $authentication) !== 1) {
            return false;
        }

        unset($cached['authentication']);

        return hash_equals($this->authentication($cached), $authentication);
    }

    /** @param array<string, mixed> $payload */
    private function authentication(array $payload): string
    {
        return hash_hmac('sha256', serialize($payload), $this->signingKey);
    }

    private function compiledRouteCacheKey(): string
    {
        return self::COMPILED_ROUTE_CACHE_KEY
            . '_'
            . substr(hash('sha256', ROOTPATH), 0, 16);
    }

    /** @return list<array{verb: string, path: string, handler: string, options: array<string, mixed>}> */
    private function discoverAutomaticRoutes(
        string $slug,
        string $modulePath,
        string $namespace,
    ): array {
        $routes = [];
        foreach ($this->phpFiles($modulePath, 'Controllers') as $file) {
            $class = $namespace . '\\Controllers\\' . substr($file['name'], 0, -4);
            if (!class_exists($class) || !is_subclass_of($class, AutoRouteController::class)) {
                continue;
            }

            array_push($routes, ...$this->controllerRoutes($slug, $class));
        }

        return $routes;
    }

    /**
     * @param class-string<AutoRouteController> $controller
     * @return list<array{verb: string, path: string, handler: string, options: array<string, mixed>}>
     */
    private function controllerRoutes(
        string $slug,
        string $controller,
    ): array {
        $reflection = new ReflectionClass($controller);
        $this->assertPublicController($reflection);
        $base = $this->controllerPath($slug, $reflection->getShortName());
        $options = [
            'namespace' => '',
            'filter' => 'permission:' . $slug . '.view',
        ];
        $routes = [];
        foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if ($method->isStatic() || $method->getDeclaringClass()->getName() !== $controller) {
                continue;
            }

            $route = $this->methodRoute($method->getName());
            if ($route === null) {
                continue;
            }

            [$verb, $action] = $route;
            $routes[] = [
                'verb' => strtoupper($verb),
                'path' => $action === '' ? $base : $base . '/' . $action,
                'handler' => $controller . '::' . $method->getName(),
                'options' => $options,
            ];
        }

        return $routes;
    }

    /** @param ReflectionClass<AutoRouteController> $reflection */
    private function assertPublicController(ReflectionClass $reflection): void
    {
        if (str_ends_with($reflection->getShortName(), 'AdminController')) {
            throw new LogicException(sprintf(
                'Administrative controller "%s" requires explicit module routes.',
                $reflection->getName(),
            ));
        }

        foreach ($reflection->getProperties() as $property) {
            $type = $property->getType();
            if (
                $type instanceof ReflectionNamedType
                && ltrim($type->getName(), '\\') === 'Modules\\Admin\\Services\\AdminPageRenderer'
            ) {
                throw new LogicException(sprintf(
                    'Administrative controller "%s" requires explicit module routes.',
                    $reflection->getName(),
                ));
            }
        }
    }

    /** @return array{0: 'get'|'post'|'put'|'patch'|'delete', 1: string}|null */
    private function methodRoute(string $method): ?array
    {
        foreach (['get', 'post', 'put', 'patch', 'delete'] as $verb) {
            if (!str_starts_with($method, $verb) || strlen($method) === strlen($verb)) {
                continue;
            }

            $suffix = substr($method, strlen($verb));
            if ($suffix === '' || !ctype_upper($suffix[0])) {
                continue;
            }

            return [$verb, $suffix === 'Index' ? '' : $this->kebab($suffix)];
        }

        return null;
    }

    private function controllerPath(string $slug, string $controller): string
    {
        $name = preg_replace('/Controller$/', '', $controller) ?? $controller;

        return strtolower($name) === str_replace(['-', '_'], '', $slug)
            ? $slug
            : $slug . '/' . $this->kebab($name);
    }

    private function kebab(string $value): string
    {
        return strtolower((string) preg_replace('/(?<!^)[A-Z]/', '-$0', $value));
    }

    private function hasRouteFile(string $modulePath): bool
    {
        $moduleRoot = realpath($modulePath);
        $routeFile = $modulePath . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'Routes.php';
        $resolvedRouteFile = realpath($routeFile);

        return $moduleRoot !== false
            && $resolvedRouteFile !== false
            && is_file($resolvedRouteFile)
            && !is_link($routeFile)
            && str_starts_with($resolvedRouteFile, $moduleRoot . DIRECTORY_SEPARATOR);
    }

    private function namespaceFor(string $slug): string
    {
        return 'Modules\\' . str_replace(' ', '', ucwords(str_replace(['-', '_'], ' ', $slug)));
    }
}
