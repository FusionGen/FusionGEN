<?php

namespace FusionGen\Themes;

use Closure;
use RuntimeException;

/** Resolves the legacy-compatible active-theme override for a native module template. */
final class ThemeModuleViewResolver
{
    private bool $activeThemeResolved = false;
    /** @var array{slug: string, path: string}|null */
    private ?array $activeTheme = null;
    /** @var array<string, mixed>|null */
    private ?array $configuration = null;
    private readonly string $modulesRoot;

    /** @param Closure(): (array{slug: string, path: string}|null) $activeThemeProvider */
    public function __construct(string $modulesRoot, private readonly Closure $activeThemeProvider)
    {
        $root = realpath($modulesRoot);
        if ($root === false || !is_dir($root)) {
            throw new RuntimeException('Native modules directory is unavailable.');
        }

        $this->modulesRoot = rtrim($root, DIRECTORY_SEPARATOR);
    }

    /**
     * Returns the theme override first and the native module directory as an include fallback.
     *
     * @return non-empty-list<string>
     */
    public function templateDirectories(string $standardDirectory, string $template): array
    {
        $module = $this->moduleSlug($standardDirectory);
        if ($module === null) {
            return [$standardDirectory];
        }
        if ($module === 'admin' || preg_match('~(?:^|/)admin(?:[_.-]|/|$)~i', $template) === 1) {
            return [$standardDirectory];
        }

        $theme = $this->activeTheme();
        if ($theme === null) {
            return [$standardDirectory];
        }

        $themeModulesRoot = $theme['path'] . DIRECTORY_SEPARATOR . 'modules';
        $overridePath = $themeModulesRoot
            . DIRECTORY_SEPARATOR
            . $module;
        if (is_link($themeModulesRoot) || is_link($overridePath)) {
            throw new RuntimeException('Theme module override directories must not be symbolic links.');
        }
        $overrideRoot = realpath($overridePath);
        if ($overrideRoot === false || !is_dir($overrideRoot)) {
            return [$standardDirectory];
        }
        if (!$this->isWithin($overrideRoot, $theme['path'])) {
            throw new RuntimeException('Theme module override escaped its theme directory.');
        }

        $candidate = $overrideRoot
            . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, $template);
        $this->assertNoSymlinkComponents($candidate, $overrideRoot);
        $resolvedCandidate = realpath($candidate);
        if ($resolvedCandidate === false || !is_file($resolvedCandidate)) {
            return [$standardDirectory];
        }
        if (is_link($candidate) || !$this->isWithin($resolvedCandidate, $overrideRoot)) {
            throw new RuntimeException('Theme module template escaped its override directory.');
        }

        return [$overrideRoot, $standardDirectory];
    }

    private function moduleSlug(string $standardDirectory): ?string
    {
        $directory = realpath($standardDirectory);
        if ($directory === false || !$this->isWithin($directory, $this->modulesRoot)) {
            return null;
        }

        $relative = substr($directory, strlen($this->modulesRoot) + 1);
        if ($relative === false) {
            return null;
        }

        $parts = preg_split('~[\\\\/]~', $relative);
        if (
            !is_array($parts)
            || count($parts) !== 2
            || $parts[1] !== 'Views'
            || preg_match('/^[a-z][a-z0-9_-]*$/', $parts[0]) !== 1
        ) {
            return null;
        }

        return $parts[0];
    }

    /** @return array{slug: string, path: string}|null */
    public function activeTheme(): ?array
    {
        if ($this->activeThemeResolved) {
            return $this->activeTheme;
        }

        $this->activeThemeResolved = true;
        $theme = ($this->activeThemeProvider)();
        if ($theme === null) {
            return null;
        }

        $slug = $theme['slug'] ?? null;
        $path = $theme['path'] ?? null;
        $resolved = is_string($path) ? realpath($path) : false;
        if (
            !is_string($slug)
            || preg_match('/^[a-z][a-z0-9_-]*$/', $slug) !== 1
            || $resolved === false
            || !is_dir($resolved)
            || is_link($path)
        ) {
            throw new RuntimeException('Enabled theme directory is unavailable.');
        }

        return $this->activeTheme = [
            'slug' => $slug,
            'path' => rtrim($resolved, DIRECTORY_SEPARATOR),
        ];
    }

    /** @return array<string, mixed> */
    public function configuration(): array
    {
        if ($this->configuration !== null) {
            return $this->configuration;
        }

        $theme = $this->activeTheme();
        if ($theme === null) {
            return $this->configuration = [];
        }

        $path = $theme['path'] . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'Theme.php';
        if (!is_file($path)) {
            return $this->configuration = [];
        }
        $resolved = realpath($path);
        if ($resolved === false || is_link(dirname($path)) || is_link($path) || !$this->isWithin($resolved, $theme['path'])) {
            log_message('error', 'Theme configuration path is unsafe.');

            return $this->configuration = [];
        }

        try {
            $configuration = require $resolved;
        } catch (\Throwable $exception) {
            log_message('error', 'Theme configuration could not be loaded: {message}', [
                'message' => $exception->getMessage(),
            ]);

            return $this->configuration = [];
        }

        return $this->configuration = is_array($configuration) ? $configuration : [];
    }

    private function isWithin(string $path, string $root): bool
    {
        $root = rtrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $root), DIRECTORY_SEPARATOR);
        $candidate = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
        if (PHP_OS_FAMILY === 'Windows') {
            $root = strtolower($root);
            $candidate = strtolower($candidate);
        }

        return str_starts_with($candidate, $root . DIRECTORY_SEPARATOR);
    }

    private function assertNoSymlinkComponents(string $path, string $root): void
    {
        if (!$this->isWithin($path, $root)) {
            throw new RuntimeException('Theme module template escaped its override directory.');
        }

        $relative = ltrim(substr($path, strlen($root)), '/\\');
        $current = $root;
        foreach (preg_split('~[\\\\/]~', $relative) ?: [] as $segment) {
            if ($segment === '') {
                continue;
            }
            $current .= DIRECTORY_SEPARATOR . $segment;
            if (is_link($current)) {
                throw new RuntimeException('Theme module templates must not contain symbolic links.');
            }
        }
    }
}
