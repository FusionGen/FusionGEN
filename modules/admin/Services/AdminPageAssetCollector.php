<?php

declare(strict_types=1);

namespace Modules\Admin\Services;

use FusionGen\Assets\AssetUrlGenerator;
use FusionGen\Themes\ModulePageAssetResolver;
use FusionGen\Themes\ThemeArea;
use FusionGen\Themes\ThemeManager;
use RuntimeException;

/** Resolves the active admin theme and all page-specific CSS and JavaScript. */
final class AdminPageAssetCollector
{
    public function __construct(
        private readonly ModulePageAssetResolver $moduleAssets,
        private readonly ThemeManager $themes,
        private readonly AssetUrlGenerator $assetUrls,
    ) {
    }

    public function collect(string $module, bool $fusionEditor): AdminPageAssets
    {
        $theme = $this->adminTheme();
        $themeAssets = $this->themeAssets($theme['slug']);
        $styleUrls = array_values(array_filter([
            $themeAssets['vendor/Bootstrap/css/bootstrap.min.css'] ?? null,
            $themeAssets['vendor/AnimateCSS/animate.compat.css'] ?? null,
            $themeAssets['vendor/Boxicons/css/boxicons.min.css'] ?? null,
            $themeAssets['vendor/font-awesome/css/font-awesome.min.css'] ?? null,
            $themeAssets['vendor/SweetAlert2/sweetalert2.min.css'] ?? null,
            $themeAssets['css/theme.css'] ?? null,
            $themeAssets['css/skins/default.css'] ?? null,
            $themeAssets['css/custom.css'] ?? null,
            $themeAssets['css/admin.css'] ?? null,
        ], 'is_string'));
        $scriptUrls = array_values(array_filter([
            $themeAssets['js/csp-style-nonce.js'] ?? null,
            $themeAssets['vendor/Bootstrap/js/bootstrap.bundle.min.js'] ?? null,
            $themeAssets['vendor/SweetAlert2/sweetalert2.min.js'] ?? null,
            $themeAssets['js/admin.js'] ?? null,
        ], 'is_string'));

        $moduleStyle = $this->moduleAssets->optionalStyle($module, 'css/admin.css');
        $moduleScript = $this->moduleAssets->optionalScript($module, 'js/admin.js');
        if ($moduleStyle !== null) {
            $styleUrls[] = $moduleStyle;
        }
        if ($moduleScript !== null) {
            $scriptUrls[] = $moduleScript;
        }

        $fusionEditorBaseUrl = '';
        $fusionEditorVersion = '';
        if ($fusionEditor) {
            [$fusionEditorBaseUrl, $fusionEditorVersion] = $this->addFusionEditor(
                $styleUrls,
                $scriptUrls,
            );
        }

        return new AdminPageAssets(
            $theme['path'],
            array_values(array_unique($styleUrls)),
            array_values(array_unique($scriptUrls)),
            $fusionEditorBaseUrl,
            $fusionEditorVersion,
            !$fusionEditor,
            $themeAssets['images/fusiongen.png'] ?? '',
            $themeAssets['images/WoW_icon.svg'] ?? '',
            $themeAssets['images/fusiongen.png'] ?? '',
        );
    }

    /**
     * @param list<string> $styleUrls
     * @param list<string> $scriptUrls
     * @return array{string, string}
     */
    private function addFusionEditor(array &$styleUrls, array &$scriptUrls): array
    {
        $csp = service('csp');
        $csp->addConnectSrc('blob:');
        $csp->addImageSrc('blob:');
        $csp->addStyleSrc('unsafe-inline');
        $csp->addStyleSrcElem('unsafe-inline');

        $editorStyle = $this->moduleAssets->optionalStyle('admin', 'css/fusion-editor.css');
        $editorCore = $this->moduleAssets->optionalScript('admin', 'js/vendor/TinyMCE/tinymce.min.js');
        $editorBootstrap = $this->moduleAssets->optionalScript('admin', 'js/fusion-editor.js');
        if ($editorStyle === null || $editorCore === null || $editorBootstrap === null) {
            throw new RuntimeException('FusionEditor assets are unavailable.');
        }

        $styleUrls[] = $editorStyle;
        $scriptUrls[] = $editorCore;
        $scriptUrls[] = $editorBootstrap;
        $baseUrl = preg_replace(
            '~/tinymce\.min\.js(?:\?.*)?$~',
            '',
            $editorCore,
        ) ?? '';
        $version = '';
        $query = parse_url($editorCore, PHP_URL_QUERY);
        if (is_string($query)) {
            parse_str($query, $queryParameters);
            $candidate = $queryParameters['v'] ?? null;
            if (is_string($candidate) && preg_match('/^[a-f0-9]{12}$/', $candidate) === 1) {
                $version = $candidate;
            }
        }

        return [$baseUrl, $version];
    }

    /** @return array{slug: string, path: string} */
    private function adminTheme(): array
    {
        $theme = $this->themes->active(ThemeArea::Admin);
        if ($theme !== null) {
            return $theme;
        }

        $this->themes->reconcile();
        foreach ($this->themes->available() as $candidate) {
            if ($candidate['area'] === ThemeArea::Admin->value && $candidate['slug'] === 'admin') {
                $this->themes->enable($candidate['slug']);
                break;
            }
        }

        $theme = $this->themes->active(ThemeArea::Admin);
        if ($theme === null) {
            throw new RuntimeException('No enabled admin theme is available.');
        }

        return $theme;
    }

    /** @return array<string, string> */
    private function themeAssets(string $slug): array
    {
        $paths = [
            'vendor/Bootstrap/css/bootstrap.min.css',
            'vendor/Bootstrap/js/bootstrap.bundle.min.js',
            'vendor/AnimateCSS/animate.compat.css',
            'vendor/Boxicons/css/boxicons.min.css',
            'vendor/font-awesome/css/font-awesome.min.css',
            'vendor/SweetAlert2/sweetalert2.min.css',
            'vendor/SweetAlert2/sweetalert2.min.js',
            'js/csp-style-nonce.js',
            'css/theme.css',
            'css/skins/default.css',
            'css/custom.css',
            'css/admin.css',
            'js/admin.js',
            'images/fusiongen.png',
            'images/WoW_icon.svg',
        ];
        $assets = $this->assetUrls->themeAssets($slug, $paths);
        if (count($assets) === count($paths)) {
            return $assets;
        }

        $this->themes->syncEnabled($slug);

        return $this->assetUrls->themeAssets($slug, $paths);
    }
}
