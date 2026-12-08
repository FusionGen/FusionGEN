<?php

namespace FusionGen\Themes;

use CodeIgniter\Autoloader\Autoloader;
use FusionGen\Packages\PackageInstallationReader;
use FusionGen\Packages\PackageInstallationState;
use FusionGen\Packages\PackageType;
use LogicException;

/** Registers enabled theme roots so CI4 can locate their Language files. */
final class ThemeLanguageAutoloader
{
    /** @var array<string, true> */
    private array $registeredNamespaces = [];

    public function __construct(
        private readonly ThemeDiscovery $discovery,
        private readonly PackageInstallationReader $installations,
        private readonly Autoloader $autoloader,
    ) {
    }

    public function registerEnabled(): void
    {
        $records = $this->installations->recordsFor(PackageType::Theme);
        foreach ($this->discovery->discover() as $theme) {
            $slug = $theme['slug'];
            if (($records[$slug]['state'] ?? null) !== PackageInstallationState::Enabled->value) {
                continue;
            }

            $namespace = $this->namespaceFor($slug);
            if (isset($this->registeredNamespaces[$namespace])) {
                continue;
            }
            if ($this->autoloader->getNamespace($namespace) !== []) {
                throw new LogicException(sprintf('Theme namespace "%s" is already registered.', $namespace));
            }

            $this->autoloader->addNamespace($namespace, $theme['path']);
            $this->registeredNamespaces[$namespace] = true;
        }
    }

    private function namespaceFor(string $slug): string
    {
        return 'Themes\\' . str_replace(' ', '', ucwords(str_replace(['-', '_'], ' ', $slug)));
    }
}
