<?php

declare(strict_types=1);

namespace FusionGen\Updates;

use RuntimeException;

/** Defines release-owned paths while preserving every operator-owned configuration. */
final class UpdatePathPolicy
{
    /** @var array<string, string>|null */
    private ?array $protected = null;

    /**
     * @param list<string> $managedDirectories
     * @param list<string> $managedFiles
     */
    public function __construct(
        private readonly string $root,
        private readonly array $managedDirectories,
        private readonly array $managedFiles,
    ) {
    }

    public function root(): string
    {
        return rtrim($this->root, '/\\');
    }

    public function destination(string $relativePath, bool $allowProtected = false): string
    {
        if (
            !$this->isManaged($relativePath)
            || (!$allowProtected && $this->isProtected($relativePath))
        ) {
            throw new RuntimeException('The release contains a path that FusionGEN may not update.');
        }

        return rtrim($this->root, '/\\')
            . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
    }

    public function isManaged(string $relativePath): bool
    {
        if (!$this->isRelative($relativePath)) {
            return false;
        }
        foreach ($this->managedFiles as $file) {
            if ($relativePath === $file) {
                return true;
            }
        }
        foreach ($this->managedDirectories as $directory) {
            if (str_starts_with(
                $relativePath,
                rtrim($directory, '/') . '/',
            )) {
                return true;
            }
        }

        return false;
    }

    public function isProtected(string $relativePath): bool
    {
        return isset($this->protectedPaths()[strtolower($relativePath)]);
    }

    public function mayPreserve(string $relativePath): bool
    {
        return $this->isManaged($relativePath)
            && (
                $this->isProtected($relativePath)
                || $this->isModuleOperatorConfiguration($relativePath)
            );
    }

    /** @return list<string> */
    public function protectedRelativePaths(): array
    {
        return array_values($this->protectedPaths());
    }

    /** @return array<string, string> */
    private function protectedPaths(): array
    {
        if ($this->protected !== null) {
            return $this->protected;
        }

        $paths = [];
        foreach ([
            '.env',
            'app/Config/connections.php',
            'app/Config/connections.key.php',
            'app/Config/connections.key.php.lock',
            'app/Config/fusion.php',
            'app/Config/mail.php',
            'app/Config/owner-config.php',
        ] as $relative) {
            $paths[strtolower($relative)] = $relative;
        }

        $configurations = glob(
            rtrim($this->root, '/\\')
            . DIRECTORY_SEPARATOR
            . 'modules'
            . DIRECTORY_SEPARATOR
            . '*'
            . DIRECTORY_SEPARATOR
            . 'Config'
            . DIRECTORY_SEPARATOR
            . '*.php',
        ) ?: [];
        foreach ($configurations as $configurationPath) {
            if (!is_file($configurationPath) || is_link($configurationPath)) {
                continue;
            }
            $module = basename(dirname($configurationPath, 2));
            $filename = basename($configurationPath);
            $path = 'modules/' . $module . '/Config/' . $filename;
            if (!$this->isModuleOperatorConfiguration($path)) {
                continue;
            }

            $paths[strtolower($path)] = $path;
        }

        $templates = glob(
            rtrim($this->root, '/\\')
            . DIRECTORY_SEPARATOR
            . 'modules'
            . DIRECTORY_SEPARATOR
            . '*'
            . DIRECTORY_SEPARATOR
            . 'Config'
            . DIRECTORY_SEPARATOR
            . '*.php.dist',
        ) ?: [];
        foreach ($templates as $templatePath) {
            $module = basename(dirname($templatePath, 2));
            $filename = substr(basename($templatePath), 0, -5);
            $path = 'modules/' . $module . '/Config/' . $filename;
            if (!$this->isModuleOperatorConfiguration($path)) {
                continue;
            }

            $paths[strtolower($path)] = $path;
        }

        return $this->protected = $paths;
    }

    private function isModuleOperatorConfiguration(string $relativePath): bool
    {
        if (preg_match(
            '#^modules/[a-z][a-z0-9_-]*/Config/([A-Za-z][A-Za-z0-9]*\.php)$#D',
            $relativePath,
            $matches,
        ) !== 1) {
            return false;
        }

        $filename = $matches[1];

        return !in_array(
            $filename,
            [
                'Callbacks.php',
                'Configuration.php',
                'Events.php',
                'Routes.php',
                'Services.php',
            ],
            true,
        ) && !str_ends_with($filename, 'Choices.php');
    }

    private function isRelative(string $path): bool
    {
        return $path !== ''
            && strlen($path) <= 512
            && !str_contains($path, '\\')
            && !str_contains($path, "\0")
            && !str_starts_with($path, '/')
            && preg_match('#(?:^|/)\.\.?(/|$)#D', $path) !== 1
            && preg_match('#^[A-Za-z]:#D', $path) !== 1;
    }
}
