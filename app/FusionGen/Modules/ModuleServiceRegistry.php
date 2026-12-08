<?php

declare(strict_types=1);

namespace FusionGen\Modules;

use RuntimeException;

/** Resolves opt-in services from enabled module-local Config/Services.php files. */
final class ModuleServiceRegistry
{
    /** @var array<string, object> */
    private array $shared = [];

    public function __construct(
        private readonly ModuleRuntimeRegistry $runtime,
        private readonly ModuleAutoloader $autoloader,
    ) {
    }

    public function get(string $module, string $service, bool $getShared = true): object
    {
        if (
            !preg_match('/^[a-z][a-z0-9_-]*$/', $module)
            || !preg_match('/^[a-z][a-zA-Z0-9_]*$/', $service)
        ) {
            throw new RuntimeException('Module service identifier is invalid.');
        }
        $key = $module . '.' . $service;
        $this->assertEnabled($module);
        if ($getShared && isset($this->shared[$key])) {
            return $this->shared[$key];
        }
        $this->autoloader->registerEnabled();
        $class = 'Modules\\'
            . str_replace(' ', '', ucwords(str_replace(['-', '_'], ' ', $module)))
            . '\\Config\\Services';
        if (!class_exists($class) || !is_callable([$class, $service])) {
            throw new RuntimeException(sprintf(
                'Enabled module "%s" does not provide service "%s".',
                $module,
                $service,
            ));
        }
        $instance = $class::$service($getShared);
        if (!is_object($instance)) {
            throw new RuntimeException(sprintf('Module service "%s.%s" must return an object.', $module, $service));
        }
        if ($getShared) {
            $this->shared[$key] = $instance;
        }

        return $instance;
    }

    private function assertEnabled(string $slug): void
    {
        if (!$this->runtime->isEnabled($slug)) {
            throw new RuntimeException(sprintf('Module "%s" is not enabled or available.', $slug));
        }
    }
}
