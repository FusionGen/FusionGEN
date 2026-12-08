<?php

namespace FusionGen\Themes;

use FusionGen\Assets\AssetUrlGenerator;
use FusionGen\Modules\ModuleManager;
use RuntimeException;

/** Resolves controller-selected module CSS and JavaScript through the asset registry. */
final class ModulePageAssetResolver
{
    private const MAX_ASSETS_PER_TYPE = 32;

    public function __construct(
        private readonly AssetUrlGenerator $assets,
        private readonly ModuleManager $modules,
        private readonly string $moduleRoot,
    ) {
    }

    /**
     * @param string|list<string> $styles
     * @param string|list<string> $scripts
     */
    public function resolve(
        ?string $module,
        string|array $styles = [],
        string|array $scripts = [],
    ): ModulePageAssets {
        $stylePaths = $this->normalize($styles, 'css', 'css');
        $scriptPaths = $this->normalize($scripts, 'js', 'js');
        if ($module === null) {
            if ($stylePaths !== [] || $scriptPaths !== []) {
                throw new RuntimeException('Module page assets require a native module controller.');
            }

            return new ModulePageAssets([], []);
        }

        return $this->resolvePaths($module, $stylePaths, $scriptPaths, true);
    }

    public function optionalStyle(string $module, string $style): ?string
    {
        return $this->optionalAsset($module, $style, 'css');
    }

    public function optionalScript(string $module, string $script): ?string
    {
        return $this->optionalAsset($module, $script, 'js');
    }

    /**
     * @param list<string> $stylePaths
     * @param list<string> $scriptPaths
     */
    private function resolvePaths(
        string $module,
        array $stylePaths,
        array $scriptPaths,
        bool $includeConventionalStyles,
    ): ModulePageAssets {
        if ($includeConventionalStyles) {
            $stylePaths = array_values(array_unique([
                ...$this->conventionalStyles($module),
                ...$stylePaths,
            ]));
        }
        $paths = array_values(array_unique([...$stylePaths, ...$scriptPaths]));
        if ($paths === []) {
            return new ModulePageAssets([], []);
        }

        $sourceRoot = realpath($this->sourceRoot($module));
        if ($sourceRoot === false) {
            throw new RuntimeException('Module asset directory does not exist.');
        }
        foreach ($paths as $path) {
            $this->assertSource($sourceRoot, $path);
        }

        $urls = $this->assets->moduleAssets($module, $paths);
        if (count($urls) !== count($paths)) {
            $this->modules->syncEnabled($module);
            $urls = $this->assets->moduleAssets($module, $paths);
        }
        if (count($urls) !== count($paths)) {
            throw new RuntimeException('A requested module page asset could not be published.');
        }

        return new ModulePageAssets(
            $this->orderedUrls($stylePaths, $urls),
            $this->orderedUrls($scriptPaths, $urls),
        );
    }

    private function optionalAsset(
        string $module,
        string $asset,
        string $type,
    ): ?string {
        if (preg_match('/^[a-z][a-z0-9_-]*$/', $module) !== 1) {
            throw new RuntimeException('Module slug is invalid.');
        }

        $paths = $this->normalize($asset, $type, $type);
        $root = realpath($this->sourceRoot($module));
        if ($root === false || $paths === []) {
            return null;
        }

        $candidate = $root
            . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, $paths[0]);
        if (!is_file($candidate)) {
            return null;
        }

        $assets = $this->resolvePaths(
            $module,
            $type === 'css' ? $paths : [],
            $type === 'js' ? $paths : [],
            false,
        );

        return $type === 'css'
            ? ($assets->styles[0] ?? null)
            : ($assets->scripts[0] ?? null);
    }

    /**
     * @param string|list<string> $assets
     * @return list<string>
     */
    private function normalize(string|array $assets, string $directory, string $extension): array
    {
        $assets = is_string($assets) ? ($assets === '' ? [] : [$assets]) : $assets;
        if (count($assets) > self::MAX_ASSETS_PER_TYPE) {
            throw new RuntimeException('Too many module page assets were requested.');
        }

        $paths = [];
        $pattern = '~^'
            . preg_quote($directory, '~')
            . '/(?:[A-Za-z0-9][A-Za-z0-9_.-]*/)*[A-Za-z0-9][A-Za-z0-9_.-]*\.'
            . preg_quote($extension, '~')
            . '$~';
        foreach ($assets as $asset) {
            if (!is_string($asset) || preg_match($pattern, $asset) !== 1) {
                throw new RuntimeException('Module page asset path is invalid.');
            }
            $paths[] = $asset;
        }

        return array_values(array_unique($paths));
    }

    /** @return list<string> */
    private function conventionalStyles(string $module): array
    {
        $root = $this->sourceRoot($module);

        return array_values(array_filter(
            ['css/style.css', 'css/' . $module . '.css'],
            static fn (string $path): bool => is_file(
                $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path),
            ),
        ));
    }

    private function assertSource(string $root, string $path): void
    {
        $candidate = $root
            . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, $path);
        $source = realpath($candidate);
        if (
            $source === false
            || !is_file($source)
            || is_link($candidate)
            || !str_starts_with($source, $root . DIRECTORY_SEPARATOR)
        ) {
            throw new RuntimeException('Requested module page asset does not exist.');
        }
    }

    private function sourceRoot(string $module): string
    {
        if (preg_match('/^[a-z][a-z0-9_-]*$/', $module) !== 1) {
            throw new RuntimeException('Module slug is invalid.');
        }

        return rtrim($this->moduleRoot, '\\/')
            . DIRECTORY_SEPARATOR
            . $module
            . DIRECTORY_SEPARATOR
            . 'Assets';
    }

    /**
     * @param list<string> $paths
     * @param array<string, string> $urls
     * @return list<string>
     */
    private function orderedUrls(array $paths, array $urls): array
    {
        return array_map(
            static fn (string $path): string => $urls[$path],
            $paths,
        );
    }
}
