<?php

declare(strict_types=1);

namespace Modules\Admin\Services;

use Config\Site;
use FusionGen\Assets\AssetUrlGenerator;
use FusionGen\Rendering\SmartyRenderer;
use FusionGen\Themes\ThemeArea;
use FusionGen\Themes\ThemeManager;
use RuntimeException;

/** Renders the ACP PIN gate without initializing the administration shell. */
final class AdminAccessPageRenderer
{
    public function __construct(
        private readonly SmartyRenderer $smarty,
        private readonly ThemeManager $themes,
        private readonly AssetUrlGenerator $assetUrls,
        private readonly Site $site,
    ) {
    }

    /** @param array<string, mixed> $data */
    public function render(
        string $templateDirectory,
        array $data,
        string $title,
        string $locale,
    ): string {
        $theme = $this->adminTheme();
        $assets = $this->themeAssets($theme['slug']);

        return $this->smarty->render(
            $templateDirectory,
            'access.tpl',
            $data + [
                'locale' => $locale,
                'title' => $title,
                'siteTitle' => $this->site->title,
                'homeUrl' => site_url(),
                'faviconUrl' => $assets['images/fusiongen.png'] ?? '',
                'logoUrl' => $assets['images/WoW_icon.svg'] ?? '',
                'scriptUrl' => $this->accessScript(),
                'styleUrls' => array_values(array_filter([
                    $assets['vendor/Bootstrap/css/bootstrap.min.css'] ?? null,
                    $assets['vendor/Boxicons/css/boxicons.min.css'] ?? null,
                    $assets['css/theme.css'] ?? null,
                    $assets['css/skins/default.css'] ?? null,
                    $assets['css/access.css'] ?? null,
                ], 'is_string')),
            ],
            false,
        );
    }

    private function accessScript(): string
    {
        try {
            return $this->assetUrls->module('admin', 'js/access.js');
        } catch (RuntimeException) {
            service('moduleManager')->syncEnabled('admin');

            return $this->assetUrls->module('admin', 'js/access.js');
        }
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
            'vendor/Boxicons/css/boxicons.min.css',
            'css/theme.css',
            'css/skins/default.css',
            'css/access.css',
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
