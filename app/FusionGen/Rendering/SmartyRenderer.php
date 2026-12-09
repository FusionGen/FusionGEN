<?php

namespace FusionGen\Rendering;

use FusionGen\Localization\LanguagePhrase;
use FusionGen\Assets\AssetMinifier;
use FusionGen\Sideboxes\RenderedSidebox;
use FusionGen\Themes\ThemeModuleViewResolver;
use RuntimeException;
use Smarty\Smarty;

/** Constrained Smarty 5 renderer for native CI4 controllers and modules. */
final class SmartyRenderer
{
    public function __construct(
        private readonly string $compileDirectory,
        private readonly ?ThemeModuleViewResolver $themeModuleViews = null,
        private readonly ?AssetMinifier $minifier = null,
    ) {
    }

    /** @param array<string, mixed> $data */
    public function render(
        string $templateDirectory,
        string $template,
        array $data = [],
        bool $allowThemeOverride = true,
    ): string {
        $root = realpath($templateDirectory);
        if ($root === false || !is_dir($root)) {
            throw new RuntimeException('Smarty template directory is unavailable.');
        }

        $this->assertTemplateName($template);
        $templateDirectories = $allowThemeOverride
            ? ($this->themeModuleViews?->templateDirectories($root, $template) ?? [$root])
            : [$root];
        $selectedRoot = $this->selectedTemplateRoot($templateDirectories, $template);
        $this->assertTemplate($selectedRoot, $template);
        $this->ensureCompileDirectory();

        $smarty = new Smarty();
        $smarty->setTemplateDir($templateDirectories);
        $smarty->setCompileDir($this->compileDirectory);
        $smarty->setCompileId(hash('sha256', implode("\0", $templateDirectories)));
        $smarty->setCaching(Smarty::CACHING_OFF);
        $smarty->setCompileCheck(Smarty::COMPILECHECK_ON);
        $smarty->setEscapeHtml(true);
        $smarty->enableSecurity(new FusionGenSmartySecurity($smarty));
        $smarty->registerFilter('pre', static function (string $source): string {
            if (preg_match('/\\bnofilter\\b/i', $source) === 1) {
                throw new RuntimeException('Smarty nofilter output is not permitted.');
            }

            return preg_replace_callback(
                '~\{lang\(\s*([\'\"])([A-Za-z][A-Za-z0-9_]*)\1\s*,\s*([\'\"])([A-Za-z][A-Za-z0-9_-]*)\3\s*\)\}~',
                static fn (array $match): string => "{lang key='" . $match[2] . "' file='" . $match[4] . "'}",
                $source,
            ) ?? $source;
        });
        $translate = static function (array $params): string {
            $key = $params['key'] ?? $params[0] ?? null;
            $file = $params['file'] ?? $params[1] ?? null;
            try {
                $key = is_string($key) && is_string($file)
                    ? LanguagePhrase::key($key, $file)
                    : (
                        is_string($key)
                            ? LanguagePhrase::fullKey($key)
                            : throw new RuntimeException('Smarty translation key is invalid.')
                    );
            } catch (\InvalidArgumentException $exception) {
                throw new RuntimeException('Smarty translation key is invalid.', 0, $exception);
            }

            return (string) lang($key);
        };
        $smarty->registerPlugin(Smarty::PLUGIN_FUNCTION, 't', $translate);
        $smarty->registerPlugin(Smarty::PLUGIN_FUNCTION, 'lang', $translate);
        $smarty->registerPlugin(Smarty::PLUGIN_FUNCTION, 'minify', function (array $params): string {
            return (new MinifyTemplatePlugin($this->minifier))->render($params);
        });
        $smarty->registerPlugin(Smarty::PLUGIN_MODIFIER, 'array', static fn (...$values): array => $values);
        $smarty->registerPlugin(
            Smarty::PLUGIN_FUNCTION,
            'sidebox_content',
            static function (array $params): string {
                $sidebox = $params['item'] ?? $params[0] ?? null;
                if (!$sidebox instanceof RenderedSidebox) {
                    throw new RuntimeException('Smarty sidebox content is invalid.');
                }

                return $sidebox->content;
            },
        );
        $smarty->registerPlugin(
            Smarty::PLUGIN_FUNCTION,
            'page_content',
            static function (array $params): string {
                $page = $params['item'] ?? $params[0] ?? null;
                if (!$page instanceof RenderedPage) {
                    throw new RuntimeException('Smarty page content is invalid.');
                }

                return $page->content;
            },
        );
        $smarty->registerPlugin(
            Smarty::PLUGIN_FUNCTION,
            'sanitized_html',
            static function (array $params): string {
                $html = $params['item'] ?? $params[0] ?? null;
                if (!$html instanceof SanitizedHtml) {
                    throw new RuntimeException('Smarty sanitized HTML is invalid.');
                }

                return $html->content;
            },
        );
        if (function_exists('service')) {
            try {
                $data['clientLanguage'] ??= service('clientLanguage')->json();
            } catch (\Throwable) {
                // Renderer contract tests run without a bootstrapped CI4 service container.
            }
        }
        if ($allowThemeOverride && count($templateDirectories) > 1 && $this->themeModuleViews !== null) {
            $data['themeConfig'] ??= $this->themeModuleViews->configuration();
        }
        $smarty->assign($data);

        return $smarty->fetch($template);
    }

    private function assertTemplate(string $root, string $template): void
    {
        $path = realpath($root . DIRECTORY_SEPARATOR . $template);
        if (
            $path === false
            || !is_file($path)
            || is_link($path)
            || !str_starts_with($path, $root . DIRECTORY_SEPARATOR)
        ) {
            throw new RuntimeException('Smarty template is outside its allowed directory.');
        }

        $source = file_get_contents($path);
        if ($source === false || preg_match('/\\bnofilter\\b/i', $source) === 1) {
            throw new RuntimeException('Smarty nofilter output is not permitted.');
        }
    }

    private function assertTemplateName(string $template): void
    {
        if (
            !preg_match('~^[A-Za-z0-9][A-Za-z0-9_./-]*\\.tpl$~', $template)
            || str_contains($template, '..')
        ) {
            throw new RuntimeException('Smarty template name is invalid.');
        }
    }

    /** @param non-empty-list<string> $directories */
    private function selectedTemplateRoot(array $directories, string $template): string
    {
        foreach ($directories as $directory) {
            if (is_file($directory . DIRECTORY_SEPARATOR . $template)) {
                return $directory;
            }
        }

        return $directories[0];
    }

    private function ensureCompileDirectory(): void
    {
        $writeRoot = realpath(WRITEPATH);
        if ($writeRoot === false || is_link($this->compileDirectory)) {
            throw new RuntimeException('Smarty compile directory must not be a symbolic link.');
        }
        $this->ensureDirectoryWithin($this->compileDirectory, $writeRoot);

        $compileRoot = realpath($this->compileDirectory);
        if (
            $writeRoot === false
            || $compileRoot === false
            || !$this->isWithin($compileRoot, $writeRoot)
        ) {
            throw new RuntimeException('Smarty compile directory escaped the writable directory.');
        }
    }

    private function ensureDirectoryWithin(string $directory, string $root): void
    {
        if (!$this->isWithin($directory, $root) || is_link($directory)) {
            throw new RuntimeException('Smarty compile directory escaped the writable directory.');
        }
        $relative = ltrim(substr($directory, strlen($root)), '/\\');
        $current = $root;
        foreach (preg_split('~[\\\\/]~', $relative) ?: [] as $segment) {
            if ($segment === '') {
                continue;
            }
            $current .= DIRECTORY_SEPARATOR . $segment;
            if (is_link($current)) {
                throw new RuntimeException('Smarty compile directory contains a symbolic link.');
            }
            if (!is_dir($current) && !mkdir($current, 0775)) {
                throw new RuntimeException('Smarty compile directory cannot be created.');
            }
        }
    }

    private function isWithin(string $path, string $root): bool
    {
        $root = rtrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $root), DIRECTORY_SEPARATOR);
        $candidate = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
        if (PHP_OS_FAMILY === 'Windows') {
            $root = strtolower($root);
            $candidate = strtolower($candidate);
        }

        return $candidate === $root || str_starts_with($candidate, $root . DIRECTORY_SEPARATOR);
    }
}
