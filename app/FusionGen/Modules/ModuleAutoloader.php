<?php

declare(strict_types=1);

namespace FusionGen\Modules;

use CodeIgniter\Autoloader\Autoloader;
use FusionGen\Modules\Events\ModuleEventProvider;
use LogicException;

/** Adds enabled, validated module roots to CI4's autoloader. */
final class ModuleAutoloader
{
    /** @var array<string, true> */
    private array $registeredNamespaces = [];

    /** @var array<string, true> */
    private array $registeredEventProviders = [];

    private bool $allRegistered = false;

    private bool $registrationInProgress = false;

    public function __construct(
        private readonly ModuleRuntimeRegistry $runtime,
        private readonly Autoloader $autoloader,
    ) {
    }

    public function registerEnabled(): void
    {
        if ($this->allRegistered || $this->registrationInProgress) {
            return;
        }

        $this->registrationInProgress = true;
        try {
            foreach ($this->runtime->bootFailures() as $slug) {
                log_message('error', 'Module {module} was not loaded because its dependencies are unavailable.', [
                    'module' => $slug,
                ]);
            }

            foreach ($this->runtime->bootable() as $module) {
                $namespace = $this->registerNamespace(
                    $module['slug'],
                    $module['path'],
                );

                $this->registerEventProvider($namespace, $module['path'], $module['slug']);
            }

            $this->allRegistered = true;
        } finally {
            $this->registrationInProgress = false;
        }
    }

    /**
     * Registers one validated module namespace without registering its events.
     * This permits migrations to run before the module becomes active.
     */
    public function registerDiscoveredNamespace(string $slug, string $modulePath): string
    {
        return $this->registerNamespace($slug, $this->moduleRoot($modulePath, $slug));
    }

    private function registerNamespace(string $slug, string $source): string
    {
        if (preg_match('/^[a-z][a-z0-9_-]*$/', $slug) !== 1) {
            throw new LogicException('Module slug is invalid.');
        }

        $namespace = $this->namespaceFor($slug);
        if (isset($this->registeredNamespaces[$namespace])) {
            return $namespace;
        }

        $registered = $this->autoloader->getNamespace($namespace);
        if ($registered !== []) {
            $matches = false;
            foreach ($registered as $path) {
                $resolved = realpath($path);
                if ($resolved !== false && $resolved === $source) {
                    $matches = true;
                    break;
                }
            }
            if (!$matches) {
                throw new LogicException(sprintf(
                    'Module namespace "%s" is already registered to another path.',
                    $namespace,
                ));
            }
        } else {
            $this->autoloader->addNamespace($namespace, $source);
        }

        $this->registeredNamespaces[$namespace] = true;

        return $namespace;
    }

    private function registerEventProvider(string $namespace, string $modulePath, string $slug): void
    {
        if (isset($this->registeredEventProviders[$namespace])) {
            return;
        }
        $path = $modulePath . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'Events.php';
        if (!is_file($path)) {
            return;
        }
        $provider = $namespace . '\\Config\\Events';
        if (!class_exists($provider) || !is_subclass_of($provider, ModuleEventProvider::class)) {
            throw new LogicException(sprintf(
                'Enabled module "%s" must provide a %s.',
                $slug,
                ModuleEventProvider::class,
            ));
        }

        (new $provider())->register();
        $this->registeredEventProviders[$namespace] = true;
    }

    private function namespaceFor(string $slug): string
    {
        return 'Modules\\' . str_replace(' ', '', ucwords(str_replace(['-', '_'], ' ', $slug)));
    }

    private function moduleRoot(string $modulePath, string $slug): string
    {
        $moduleRoot = realpath($modulePath);

        if (
            $moduleRoot === false
            || !is_dir($moduleRoot)
            || is_link($modulePath)
        ) {
            throw new LogicException(sprintf('Enabled module "%s" has no safe module root.', $slug));
        }

        return $moduleRoot;
    }
}
