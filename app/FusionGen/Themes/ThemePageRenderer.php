<?php

namespace FusionGen\Themes;

use Config\Site;
use FusionGen\Assets\AssetUrlGenerator;
use FusionGen\Localization\ManifestTextResolver;
use FusionGen\Modules\CurrentModuleResolver;
use FusionGen\Modules\ModuleAvailability;
use FusionGen\Rendering\RenderedPage;
use FusionGen\Rendering\SmartyRenderer;
use FusionGen\Sideboxes\SideboxRenderer;

/** Wraps a native module fragment in the enabled CI4 theme layout. */
final class ThemePageRenderer
{
    public function __construct(
        private readonly ThemeModuleViewResolver $themeModuleViews,
        private readonly CurrentModuleResolver $currentModule,
        private readonly ModulePageAssetResolver $modulePageAssets,
        private readonly SmartyRenderer $smarty,
        private readonly SideboxRenderer $sideboxes,
        private readonly AssetUrlGenerator $assets,
        private readonly ThemeNavigationRepository $navigation,
        private readonly ThemeSliderRepository $slider,
        private readonly ThemeAccountSummaryReader $account,
        private readonly ThemeVoteReminder $voteReminder,
        private readonly ThemeAnalytics $analytics,
        private readonly Site $site,
        private readonly ModuleAvailability $moduleAvailability,
    ) {
    }

    /**
     * @param string|list<string> $styles Module-relative CSS paths.
     * @param string|list<string> $scripts Module-relative JavaScript paths.
     * @param list<string> $additionalStyleUrls URLs previously resolved by the internal asset registry.
     * @param list<array{label: string, path?: string}> $breadcrumbItems Optional controller-provided breadcrumb items.
     * @param list<array{type: string, title: string, href: string}> $alternateLinks
     */
    public function render(
        string $content,
        string $title,
        string $locale,
        string|array $styles = [],
        string|array $scripts = [],
        array $additionalStyleUrls = [],
        array $breadcrumbItems = [],
        array $alternateLinks = [],
    ): string {
        $theme = $this->activeTheme();
        if ($theme === null) {
            return $content;
        }

        $module = $this->currentModule->slug();
        $currentPath = trim(service('request')->getUri()->getPath(), '/');
        $isLandingPage = $currentPath === '' || $currentPath === 'news';
        $isNewsPage = $isLandingPage
            || $currentPath === 'news'
            || preg_match('#^news/[0-9]+$#', $currentPath) === 1;
        $themeConfiguration = $this->themeConfiguration($theme);
        $sideboxes = $this->themeShowsSideboxes($themeConfiguration, $module)
            ? $this->sideboxes->render($locale)
            : [];
        $navigation = $this->navigation->all($locale, $currentPath);
        $menuSplit = (int) ceil(count($navigation['top']) / 2);
        $slides = $isNewsPage && $this->site->sliderEnabled ? $this->slider->all($locale) : [];
        $assets = $this->ensureThemeAssets($theme, $module, $scripts, $themeConfiguration, $sideboxes);
        $moduleAssets = $this->modulePageAssets->resolve($module, $styles, $scripts);
        $customStylePath = $this->themeCustomStyle($theme['path']);
        $customStyleUrl = $customStylePath !== null
            ? ($assets[$customStylePath] ?? null)
            : null;
        $customStyleUrls = is_string($customStyleUrl) ? [$customStyleUrl] : [];
        $styleUrls = array_values(array_unique([
            ...$this->internalAssetUrls($additionalStyleUrls),
            ...$this->styleUrls($theme, $module, $assets, $moduleAssets->styles),
            ...$this->sideboxStyleUrls($theme, $sideboxes, $assets),
            ...$customStyleUrls,
        ]));
        $scriptUrls = array_values(array_unique([
            ...$this->themeModuleScripts($theme, $module, $scripts, $assets, $moduleAssets->scripts),
            ...$this->sideboxScriptUrls($theme, $sideboxes, $assets),
        ]));

        return $this->smarty->render($theme['path'] . DIRECTORY_SEPARATOR . 'Views', 'layout.tpl', [
            'page' => new RenderedPage($content),
            'moduleSlug' => $module ?? 'content',
            'isHomepage' => $isLandingPage,
            'sideboxes' => $sideboxes,
            'hasSideboxes' => $sideboxes !== [],
            'slides' => $slides,
            'hasSlider' => $slides !== [],
            'sliderInterval' => $this->site->sliderInterval,
            'menuTop' => $navigation['top'],
            'menuSplit' => $menuSplit,
            'menuTopLeft' => array_slice($navigation['top'], 0, $menuSplit),
            'menuTopRight' => array_slice($navigation['top'], $menuSplit),
            'menuSide' => $navigation['side'],
            'menuBottom' => $navigation['bottom'],
            'features' => $this->themeFeatures(
                $theme,
                $themeConfiguration,
                $locale,
            ),
            'featureImages' => $this->assetUrls($assets, [
                'images/art/hero-wide.webp',
                'images/art/hero-mage.webp',
                'images/art/feature-gnome.webp',
                'images/art/feature-book.webp',
                'images/art/feature-walrus.webp',
            ]),
            'featureIcons' => $this->assetUrls($assets, [
                'images/features/icons/1.webp',
                'images/features/icons/2.webp',
                'images/features/icons/3.webp',
                'images/features/icons/4.webp',
                'images/features/icons/5.webp',
            ]),
            'breadcrumbs' => $this->breadcrumbs(
                $navigation,
                $currentPath,
                $title,
                $breadcrumbItems,
            ),
            'voteReminder' => $this->moduleAvailability->canAccess('vote')
                ? $this->voteReminder->current()
                : ['show' => false, 'imageUrl' => ''],
            'moduleAccess' => [
                'vote' => $this->moduleAvailability->canAccess('vote'),
                'donate' => $this->moduleAvailability->canAccess('donate'),
                'store' => $this->moduleAvailability->canAccess('store'),
            ],
            'analytics' => $this->analytics->current(),
            'account' => $this->account->current(),
            'accountMenuLinks' => ThemeAccountMenu::links(
                $themeConfiguration,
                $this->moduleAvailability->canAccess(...),
                static fn (string $path): string => site_url($path),
            ),
            'title' => $title,
            'siteTitle' => $this->site->title,
            'siteDescription' => $this->site->description,
            'siteKeywords' => $this->site->keywords,
            'serverName' => $this->site->serverName !== '' ? $this->site->serverName : $this->site->title,
            'homeUrl' => site_url('/'),
            'loginUrl' => site_url('login'),
            'registerUrl' => site_url('register'),
            'accountUrl' => site_url('ucp'),
            'avatarUrl' => site_url('ucp/avatar'),
            'voteUrl' => site_url('vote'),
            'donateUrl' => site_url('donate'),
            'storeUrl' => site_url('store'),
            'logoutUrl' => site_url('logout'),
            'localeUrl' => site_url('sidebox_language_picker'),
            'connectUrl' => site_url('page/connect'),
            'mailQueueUrl' => $this->mailQueueUrl(),
            'social' => $this->social(),
            'assets' => $assets,
            'assetStyleUrl' => $assets['css/style.css'] ?? '',
            'styleUrls' => $styleUrls,
            'scriptUrls' => $scriptUrls,
            'alternateLinks' => $this->alternateLinks($alternateLinks),
            'locale' => $locale,
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
            'text' => $this->text(),
        ]);
    }

    /**
     * @param list<array{type: string, title: string, href: string}> $links
     * @return list<array{type: string, title: string, href: string}>
     */
    private function alternateLinks(array $links): array
    {
        $safe = [];
        foreach ($links as $link) {
            $type = trim((string) ($link['type'] ?? ''));
            $title = trim((string) ($link['title'] ?? ''));
            $href = trim((string) ($link['href'] ?? ''));
            if (
                $type === ''
                || $title === ''
                || $href === ''
                || !str_starts_with($href, rtrim(site_url('/'), '/'))
            ) {
                continue;
            }
            $safe[] = compact('type', 'title', 'href');
        }

        return $safe;
    }

    /**
     * @param array{
     *     top: list<array<string, mixed>>,
     *     side: list<array<string, mixed>>,
     *     bottom: list<array<string, mixed>>
     * } $navigation
     * @param list<array{label: string, path?: string}> $explicit
     * @return list<array{label: string, url: string, current: bool}>
     */
    private function breadcrumbs(
        array $navigation,
        string $currentPath,
        string $title,
        array $explicit,
    ): array {
        $currentPath = trim($currentPath, '/');
        $home = (string) lang('Theme.home');
        if ($currentPath === '') {
            return [];
        }

        $items = [[
            'label' => $home,
            'url' => site_url('/'),
            'current' => false,
        ]];
        if ($explicit !== []) {
            foreach ($explicit as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $label = trim((string) ($item['label'] ?? ''));
                $path = trim((string) ($item['path'] ?? ''), '/');
                if ($label === '' || ($path !== '' && !$this->safeBreadcrumbPath($path))) {
                    continue;
                }
                if ($this->sameBreadcrumbLabel($label, $title)) {
                    continue;
                }
                $items[] = [
                    'label' => $label,
                    'url' => $path !== '' ? site_url($path) : '',
                    'current' => false,
                ];
            }
        } else {
            $active = $this->activeNavigationItem($navigation);
            if (
                $active !== null
                && trim((string) ($active['name'] ?? '')) !== ''
                && !$this->sameBreadcrumbLabel((string) $active['name'], $title)
                && !$this->isCurrentBreadcrumbUrl((string) ($active['url'] ?? ''), $currentPath)
                && (string) ($active['url'] ?? '') !== site_url('/')
            ) {
                $items[] = [
                    'label' => trim((string) $active['name']),
                    'url' => (string) $active['url'],
                    'current' => false,
                ];
            }
        }

        $items[] = [
            'label' => trim($title) !== '' ? trim($title) : $this->site->title,
            'url' => '',
            'current' => true,
        ];

        return $items;
    }

    private function sameBreadcrumbLabel(string $first, string $second): bool
    {
        $first = preg_replace('/\s+/u', ' ', trim($first));
        $second = preg_replace('/\s+/u', ' ', trim($second));

        if (!is_string($first) || !is_string($second)) {
            return false;
        }

        return mb_strtolower($first, 'UTF-8') === mb_strtolower($second, 'UTF-8');
    }

    private function isCurrentBreadcrumbUrl(string $url, string $currentPath): bool
    {
        if ($url === '' || $url === '#') {
            return false;
        }

        return rtrim($url, '/') === rtrim(site_url($currentPath), '/');
    }

    /**
     * @param array{
     *     top: list<array<string, mixed>>,
     *     side: list<array<string, mixed>>,
     *     bottom: list<array<string, mixed>>
     * } $navigation
     * @return array<string, mixed>|null
     */
    private function activeNavigationItem(array $navigation): ?array
    {
        $active = null;
        foreach (['top', 'side', 'bottom'] as $position) {
            foreach ($navigation[$position] as $item) {
                $children = is_array($item['children'] ?? null)
                    ? $item['children']
                    : [];
                foreach ([$item, ...$children] as $candidate) {
                    if (($candidate['active'] ?? false) === true && ($candidate['url'] ?? '#') !== '#') {
                        $active = $candidate;
                    }
                }
            }
        }

        return $active;
    }

    private function safeBreadcrumbPath(string $path): bool
    {
        return !str_contains($path, '..')
            && preg_match('#^[A-Za-z0-9][A-Za-z0-9_/-]*$#', $path) === 1;
    }

    /** @param list<string> $urls @return list<string> */
    private function internalAssetUrls(array $urls): array
    {
        $publicBase = rtrim(site_url('assets'), '/');

        return array_values(array_filter($urls, static function (mixed $url) use ($publicBase): bool {
            if (!is_string($url) || $url === '') {
                return false;
            }

            $path = strtok($url, '?');

            return is_string($path)
                && ($path === $publicBase || str_starts_with($path, $publicBase . '/'));
        }));
    }

    /** @return array{slug: string, path: string}|null */
    private function activeTheme(): ?array
    {
        return $this->themeModuleViews->activeTheme();
    }

    /**
     * @param array{slug: string, path: string} $theme
     * @return array<string, mixed>
     */
    private function themeConfiguration(array $theme): array
    {
        $path = $theme['path']
            . DIRECTORY_SEPARATOR
            . 'Config'
            . DIRECTORY_SEPARATOR
            . 'Theme.php';
        if (!is_file($path)) {
            return [];
        }
        $resolvedPath = realpath($path);
        if (
            $resolvedPath === false
            || is_link(dirname($path))
            || is_link($path)
            || !$this->pathWithin($resolvedPath, $theme['path'])
        ) {
            log_message('error', 'Theme sidebox configuration path is unsafe.');

            return [];
        }

        try {
            $configuration = require $resolvedPath;
        } catch (\Throwable $exception) {
            log_message('error', 'Theme sidebox configuration could not be loaded: {message}', [
                'message' => $exception->getMessage(),
            ]);

            return [];
        }

        return is_array($configuration) ? $configuration : [];
    }

    /** @param array<string, mixed> $configuration */
    private function themeShowsSideboxes(array $configuration, ?string $module): bool
    {
        if ($module === null) {
            return false;
        }
        $modules = is_array($configuration['sidebox_modules'] ?? null)
            ? $configuration['sidebox_modules']
            : ['news'];
        if (count($modules) > 128) {
            return false;
        }
        foreach ($modules as $configuredModule) {
            if (!is_string($configuredModule)) {
                continue;
            }
            if ($configuredModule === '*' || $configuredModule === $module) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array{slug: string, path: string} $theme
     * @param array<string, mixed> $configuration
     * @return list<array{iconClass: string, title: string, description: string}>
     */
    private function themeFeatures(
        array $theme,
        array $configuration,
        string $locale,
    ): array {
        $configuredFeatures = $configuration['features'] ?? [];
        if (!is_array($configuredFeatures) || count($configuredFeatures) > 12) {
            return [];
        }

        $features = [];
        foreach ($configuredFeatures as $feature) {
            if (!is_array($feature) || ($feature['enabled'] ?? true) !== true) {
                continue;
            }
            $iconClass = trim((string) ($feature['icon'] ?? 'fa fa-star'));
            if (preg_match('/^fa fa-[a-z0-9-]+$/', $iconClass) !== 1) {
                $iconClass = 'fa fa-star';
            }
            $title = ManifestTextResolver::resolve(
                $feature['title'] ?? null,
                '',
                $theme['path'],
                $locale,
            );
            $description = ManifestTextResolver::resolve(
                $feature['description'] ?? null,
                '',
                $theme['path'],
                $locale,
            );
            if ($title === '') {
                continue;
            }
            $features[] = [
                'iconClass' => $iconClass,
                'title' => mb_substr($title, 0, 80),
                'description' => mb_substr($description, 0, 160),
            ];
        }

        return $features;
    }

    private function pathWithin(string $path, string $root): bool
    {
        $root = rtrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $root), DIRECTORY_SEPARATOR);
        $candidate = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
        if (PHP_OS_FAMILY === 'Windows') {
            $root = strtolower($root);
            $candidate = strtolower($candidate);
        }

        return str_starts_with($candidate, $root . DIRECTORY_SEPARATOR);
    }

    /** @return array<string, string> */
    private function themeAssets(string $theme, array $relativePaths): array
    {
        try {
            return $this->assets->themeAssets($theme, $relativePaths);
        } catch (\RuntimeException) {
            return [];
        }
    }

    /** @return array<string, string> */
    private function ensureThemeAssets(array $theme, ?string $module, string|array $scripts, array $configuration, array $sideboxes): array
    {
        $paths = $this->themeAssetPaths($theme['path'], $module, $scripts, $configuration);
        foreach ($sideboxes as $sidebox) {
            $sideboxModule = 'sidebox_' . $sidebox->type;
            foreach (['css/sidebox.css', 'js/sidebox.js'] as $relativePath) {
                $path = $this->themeModuleAsset($theme['path'], $sideboxModule, $relativePath);
                if ($path !== null) {
                    $paths[] = $path;
                }
            }
        }
        $paths = array_values(array_unique($paths));
        $assets = $this->sweetAlertAliases($this->themeAssets($theme['slug'], $paths));
        $requiredAssets = [
            'css/style.css',
            'css/core/default.css',
            'css/core/tooltip.css',
            'vendor/Bootstrap/css/bootstrap.min.css',
            'vendor/font-awesome/css/font-awesome.min.css',
            'vendor/jQuery/jquery.min.js',
        ];
        $tooltipScript = $theme['path'] . DIRECTORY_SEPARATOR . 'Assets'
            . DIRECTORY_SEPARATOR . 'js' . DIRECTORY_SEPARATOR . 'tooltip.js';
        if (is_file($tooltipScript)) {
            $requiredAssets[] = 'js/tooltip.js';
        }
        $homeScript = $theme['path'] . DIRECTORY_SEPARATOR . 'Assets'
            . DIRECTORY_SEPARATOR . 'js' . DIRECTORY_SEPARATOR . 'home.js';
        if (is_file($homeScript)) {
            $requiredAssets[] = 'js/home.js';
        }
        foreach (['vendor/SweetAlert2/sweetalert2.min.css', 'vendor/SweetAlert2/sweetalert2.min.js'] as $sweetAlertAsset) {
            $source = $theme['path'] . DIRECTORY_SEPARATOR . 'Assets' . DIRECTORY_SEPARATOR
                . str_replace('/', DIRECTORY_SEPARATOR, $sweetAlertAsset);
            $legacySource = $theme['path'] . DIRECTORY_SEPARATOR . 'Assets' . DIRECTORY_SEPARATOR
                . str_replace('/', DIRECTORY_SEPARATOR, str_replace('SweetAlert2', 'Sweetalert2', $sweetAlertAsset));
            if (is_file($source) || is_file($legacySource)) {
                $requiredAssets[] = $sweetAlertAsset;
            }
        }
        foreach (['js/csp-style-nonce.js', 'js/alerts.js'] as $optionalScript) {
            $source = $theme['path'] . DIRECTORY_SEPARATOR . 'Assets' . DIRECTORY_SEPARATOR
                . str_replace('/', DIRECTORY_SEPARATOR, $optionalScript);
            if (is_file($source)) {
                $requiredAssets[] = $optionalScript;
            }
        }
        $customStyle = $this->themeCustomStyle($theme['path']);
        if ($customStyle !== null) {
            $requiredAssets[] = $customStyle;
        }
        $moduleStyle = $this->themeModuleStyle($theme['path'], $module);
        if ($moduleStyle !== null) {
            $requiredAssets[] = $moduleStyle;
        }
        array_push($requiredAssets, ...$this->configuredThemeAssets($theme['path'], $configuration));
        foreach ($paths as $path) {
            if (str_starts_with($path, 'modules/')) {
                $requiredAssets[] = $path;
            }
        }
        foreach ($requiredAssets as $required) {
            if (isset($assets[$required])) {
                continue;
            }

            try {
                service('themeManager')->syncEnabled($theme['slug']);

                return $this->sweetAlertAliases($this->themeAssets($theme['slug'], $paths));
            } catch (\Throwable $exception) {
                log_message('error', 'Enabled theme assets could not be synchronized: {message}', [
                    'message' => $exception->getMessage(),
                ]);

                return $assets;
            }
        }

        return $assets;
    }

    /** @param array<string, string> $assets
     * @return array<string, string>
     */
    private function sweetAlertAliases(array $assets): array
    {
        foreach (['css', 'js'] as $extension) {
            $preferred = 'vendor/SweetAlert2/sweetalert2.min.' . $extension;
            $legacy = 'vendor/Sweetalert2/sweetalert2.min.' . $extension;
            if (!isset($assets[$preferred]) && isset($assets[$legacy])) {
                $assets[$preferred] = $assets[$legacy];
            }
        }

        return $assets;
    }

    /**
     * @param array<string, string> $themeAssets
     * @param list<string> $explicit
     * @return list<string>
     */
    private function styleUrls(array $theme, ?string $module, array $themeAssets, array $explicit): array
    {
        $styles = array_values(array_filter(
            $explicit,
            static fn (mixed $url): bool => is_string($url) && $url !== '',
        ));
        if ($module === null) {
            return array_values(array_unique($styles));
        }

        $themeStyle = $this->themeModuleStyle($theme['path'], $module);
        if ($themeStyle !== null && isset($themeAssets[$themeStyle])) {
            $styles[] = $themeAssets[$themeStyle];
        }
        foreach (['css/style.css', 'css/' . $module . '.css'] as $relativePath) {
            $themeModuleStyle = $this->themeModuleAsset($theme['path'], $module, $relativePath);
            if ($themeModuleStyle !== null && isset($themeAssets[$themeModuleStyle])) {
                $styles[] = $themeAssets[$themeModuleStyle];
            }
        }

        return array_values(array_unique($styles));
    }

    /** @return list<string> */
    private function themeAssetPaths(string $themePath, ?string $module, string|array $scripts, array $configuration): array
    {
        $paths = [
            'images/favicon.ico',
            'images/nav/logo.webp',
            'images/nav/logo.svg',
            'images/art/hero-wide.webp',
            'images/art/hero-mage.webp',
            'images/art/feature-gnome.webp',
            'images/art/feature-book.webp',
            'images/art/feature-walrus.webp',
            'images/features/cards/arrow.webp',
            'images/features/icons/1.webp',
            'images/features/icons/2.webp',
            'images/features/icons/3.webp',
            'images/features/icons/4.webp',
            'images/features/icons/5.webp',
            'vendor/Bootstrap/css/bootstrap.min.css',
            'vendor/font-awesome/css/font-awesome.min.css',
            'vendor/AnimateCSS/4.1.1/animate.min.css',
            'vendor/OwlCarousel2/css/owl.carousel.min.css',
            'vendor/OwlCarousel2/css/owl.theme.default.min.css',
            'vendor/MagnificPopup/css/magnific-popup.css',
            'vendor/SweetAlert2/sweetalert2.min.css',
            'vendor/SweetAlert2/sweetalert2.min.js',
            'vendor/Sweetalert2/sweetalert2.min.css',
            'vendor/Sweetalert2/sweetalert2.min.js',
            'css/core/default.css',
            'css/core/tooltip.css',
            'css/style.css',
            'vendor/jQuery/jquery.min.js',
            'vendor/Bootstrap/js/bootstrap.bundle.min.js',
            'vendor/OwlCarousel2/js/owl.carousel.min.js',
            'vendor/MagnificPopup/js/jquery.magnific-popup.min.js',
            'js/main.js',
            'js/csp-style-nonce.js',
            'js/alerts.js',
            'js/tooltip.js',
            'js/analytics.js',
            'js/slider.js',
            'js/home.js',
        ];
        $moduleStyle = $this->themeModuleStyle($themePath, $module);
        if ($moduleStyle !== null) {
            $paths[] = $moduleStyle;
        }
        if ($module !== null) {
            foreach (['css/style.css', 'css/' . $module . '.css'] as $relativePath) {
                $path = $this->themeModuleAsset($themePath, $module, $relativePath);
                if ($path !== null) {
                    $paths[] = $path;
                }
            }
            foreach (is_array($scripts) ? $scripts : [$scripts] as $relativePath) {
                if (is_string($relativePath)) {
                    $path = $this->themeModuleAsset($themePath, $module, $relativePath);
                    if ($path !== null) {
                        $paths[] = $path;
                    }
                }
            }
        }
        array_push($paths, ...$this->configuredThemeAssets($themePath, $configuration));
        $customStyle = $this->themeCustomStyle($themePath);
        if ($customStyle !== null) {
            $paths[] = $customStyle;
        }

        return array_values(array_unique($paths));
    }

    /** @param array<string, mixed> $configuration
     * @return list<string>
     */
    private function configuredThemeAssets(string $themePath, array $configuration): array
    {
        $configured = $configuration['required_assets'] ?? [];
        if (!is_array($configured) || count($configured) > 128) {
            return [];
        }

        $paths = [];
        foreach ($configured as $path) {
            if (!is_string($path)
                || preg_match('~^(?:[A-Za-z0-9][A-Za-z0-9._-]*/)*[A-Za-z0-9][A-Za-z0-9_.-]*\.(?:css|js|woff2|woff|ttf|otf|svg|png|jpe?g|webp|avif|gif|ico|mp4|webm)$~', $path) !== 1) {
                continue;
            }
            if (preg_match('~^modules/([a-z][a-z0-9_-]*)/(.+)$~', $path, $matches) === 1) {
                $source = $themePath . DIRECTORY_SEPARATOR . 'modules' . DIRECTORY_SEPARATOR
                    . $matches[1] . DIRECTORY_SEPARATOR . 'Assets' . DIRECTORY_SEPARATOR
                    . str_replace('/', DIRECTORY_SEPARATOR, $matches[2]);
            } else {
                $source = $themePath . DIRECTORY_SEPARATOR . 'Assets' . DIRECTORY_SEPARATOR
                    . str_replace('/', DIRECTORY_SEPARATOR, $path);
            }
            if (is_file($source) && !is_link($source)) {
                $paths[] = $path;
            }
        }

        return array_values(array_unique($paths));
    }

    /**
     * @param array<string, string> $assets
     * @param list<string> $paths
     * @return list<string>
     */
    private function assetUrls(array $assets, array $paths): array
    {
        return array_map(
            static fn (string $path): string => $assets[$path] ?? '',
            $paths,
        );
    }

    private function themeModuleStyle(string $themePath, ?string $module): ?string
    {
        if ($module === null) {
            return null;
        }

        $relativePath = 'css/modules/' . $module . '.css';
        $source = $themePath
            . DIRECTORY_SEPARATOR
            . 'Assets'
            . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);

        return is_file($source) ? $relativePath : null;
    }

    private function themeModuleAsset(string $themePath, ?string $module, string $relativePath): ?string
    {
        if ($module === null || preg_match('/^[a-z][a-z0-9_-]*$/', $module) !== 1
            || preg_match('~^(?:css|js)/[A-Za-z0-9_.-]+\.(?:css|js)$~', $relativePath) !== 1) {
            return null;
        }

        $source = $themePath . DIRECTORY_SEPARATOR . 'modules' . DIRECTORY_SEPARATOR . $module
            . DIRECTORY_SEPARATOR . 'Assets' . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);

        return is_file($source) && !is_link($source)
            ? 'modules/' . $module . '/' . $relativePath
            : null;
    }

    /** @param array<string, string> $assets
     * @param list<string> $moduleUrls
     * @return list<string>
     */
    private function themeModuleScripts(array $theme, ?string $module, string|array $scripts, array $assets, array $moduleUrls): array
    {
        $requested = array_values(array_unique(array_filter(
            is_array($scripts) ? $scripts : [$scripts],
            static fn (mixed $script): bool => is_string($script) && $script !== '',
        )));
        foreach ($requested as $index => $script) {
            $path = $this->themeModuleAsset($theme['path'], $module, $script);
            if ($path !== null && isset($assets[$path], $moduleUrls[$index])) {
                $moduleUrls[$index] = $assets[$path];
            }
        }

        return $moduleUrls;
    }

    /**
     * @param list<\FusionGen\Sideboxes\RenderedSidebox> $sideboxes
     * @return list<string>
     */
    private function sideboxStyleUrls(array $theme, array $sideboxes, array $themeAssets): array
    {
        return $this->sideboxAssetUrls($theme, $sideboxes, $themeAssets, 'css', 'css/sidebox.css');
    }

    /**
     * @param list<\FusionGen\Sideboxes\RenderedSidebox> $sideboxes
     * @return list<string>
     */
    private function sideboxScriptUrls(array $theme, array $sideboxes, array $themeAssets): array
    {
        return $this->sideboxAssetUrls($theme, $sideboxes, $themeAssets, 'js', 'js/sidebox.js');
    }

    /**
     * @param list<\FusionGen\Sideboxes\RenderedSidebox> $sideboxes
     * @return list<string>
     */
    private function sideboxAssetUrls(array $theme, array $sideboxes, array $themeAssets, string $type, string $path): array
    {
        $urls = [];
        $resolved = [];
        foreach ($sideboxes as $sidebox) {
            $module = 'sidebox_' . $sidebox->type;
            if (isset($resolved[$module])) {
                continue;
            }
            $resolved[$module] = true;

            $themePath = $this->themeModuleAsset($theme['path'], $module, $path);
            if ($type === 'js' && $themePath !== null && isset($themeAssets[$themePath])) {
                $urls[] = $themeAssets[$themePath];
                continue;
            }

            try {
                $url = $type === 'css'
                    ? $this->modulePageAssets->optionalStyle($module, $path)
                    : $this->modulePageAssets->optionalScript($module, $path);
                if ($url !== null) {
                    $urls[] = $url;
                }
            } catch (\RuntimeException $exception) {
                log_message('error', 'Sidebox asset for module {module} could not be loaded: {message}', [
                    'module' => $module,
                    'message' => $exception->getMessage(),
                ]);
            }
            if ($type === 'css' && $themePath !== null && isset($themeAssets[$themePath])) {
                $urls[] = $themeAssets[$themePath];
            }
        }

        return $urls;
    }

    /** @return array<string, string> */
    private function text(): array
    {
        $keys = [
            'home',
            'login',
            'register',
            'language',
            'sideboxes',
            'welcome',
            'account',
            'vote',
            'donate',
            'store',
            'logout',
            'donationPoints',
            'votingPoints',
            'footerLegal',
            'copyright',
            'breadcrumb',
            'voteReminderTitle',
            'voteReminderMessage',
            'voteNow',
            'dismiss',
            'analyticsConsentTitle',
            'analyticsConsentMessage',
            'analyticsAccept',
            'analyticsDecline',
            'analyticsPreferences',
            'backgroundRequestFailed',
            'latestNews',
            'welcomeTitle',
            'welcomeSubtitle',
            'learnMore',
            'createAccount',
            'createAccountHint',
            'connect',
            'connectHint',
            'discordServer',
            'discordHint',
            'features',
            'featureRealms',
            'featureRealmsHint',
            'featureSecurity',
            'featureSecurityHint',
            'featureSystems',
            'featureSystemsHint',
            'featureCommunity',
            'featureCommunityHint',
            'exploreWorld',
            'exploreWorldHint',
            'joinCommunity',
            'joinCommunityHint',
            'accountCenter',
            'accountCenterHint',
        ];

        return array_combine(
            $keys,
            array_map(static fn (string $key): string => (string) lang('Theme.' . $key), $keys),
        );
    }

    /** @return array{facebook: string, twitter: string, youtube: string, discord: string, instagram: string} */
    private function social(): array
    {
        return [
            'facebook' => $this->externalUrl($this->site->facebookUrl),
            'twitter' => $this->externalUrl($this->site->twitterUrl),
            'youtube' => $this->externalUrl($this->site->youtubeUrl),
            'discord' => $this->externalUrl($this->site->discordUrl),
            'instagram' => $this->externalUrl($this->site->instagramUrl),
        ];
    }

    private function externalUrl(string $url): string
    {
        $url = trim($url);

        return preg_match('#^https://#i', $url) === 1
            && filter_var($url, FILTER_VALIDATE_URL) !== false
                ? $url
                : '';
    }

    private function themeCustomStyle(string $themePath): ?string
    {
        $relativePath = 'css/custom.css';
        $absolutePath = $themePath
            . DIRECTORY_SEPARATOR
            . 'Assets'
            . DIRECTORY_SEPARATOR
            . 'css'
            . DIRECTORY_SEPARATOR
            . 'custom.css';

        return is_file($absolutePath) ? $relativePath : null;
    }

    private function mailQueueUrl(): string
    {
        try {
            return service('mailQueueRepository')->hasPending()
                ? site_url('mail-queue/process')
                : '';
        } catch (\Throwable) {
            return '';
        }
    }
}
