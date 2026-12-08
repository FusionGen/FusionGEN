<?php

namespace Modules\Ucp\Services;

use FusionGen\Assets\AssetUrlGenerator;
use FusionGen\Authorization\AuthorizationService;
use FusionGen\Authorization\Permission;
use FusionGen\Localization\JsonTranslations;
use FusionGen\Modules\ModuleManager;
use FusionGen\Rendering\SmartyRenderer;
use FusionGen\Themes\NavigationIconCatalog;
use FusionGen\Themes\ThemeAccountSummaryReader;
use FusionGen\Themes\ThemePageRenderer;
use Modules\Ucp\Infrastructure\UcpNavigationRepository;
use Throwable;

final class UcpPageRenderer
{
    private bool $assetsSynchronized = false;

    public function __construct(
        private readonly SmartyRenderer $smarty,
        private readonly ThemePageRenderer $theme,
        private readonly AssetUrlGenerator $assets,
        private readonly ModuleManager $modules,
        private readonly AuthorizationService $authorization,
        private readonly UcpNavigationRepository $navigation,
        private readonly ThemeAccountSummaryReader $account,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     * @param string|list<string>|null $script
     * @param list<string> $additionalStyles
     */
    public function render(
        string $template,
        string $title,
        string $active,
        string $locale,
        array $data = [],
        string|array|null $script = null,
        array $additionalStyles = [],
    ): string {
        $content = $this->smarty->render(
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views',
            $template,
            $data + $this->sharedData($active),
        );
        $styles = ['css/ucp.css'];
        foreach ($additionalStyles as $style) {
            if (is_string($style)) {
                $styles[] = $style;
            }
        }

        return $this->theme->render(
            $content,
            $title,
            $locale,
            styles: $styles,
            scripts: $script ?? [],
        );
    }

    /**
     * Renders another enabled module inside the shared UCP navigation without
     * coupling that module's Smarty templates to the UCP directory.
     *
     * @param array<string, mixed> $data
     * @param list<string> $styles
     */
    public function renderModule(
        string $templateDirectory,
        string $template,
        string $title,
        string $active,
        string $locale,
        array $data = [],
        array $styles = [],
        ?string $script = null,
    ): string {
        $content = $this->smarty->render(
            $templateDirectory,
            $template,
            $data + $this->sharedData($active),
        );

        return $this->theme->render(
            $content,
            $title,
            $locale,
            styles: $styles,
            scripts: $script ?? [],
            additionalStyleUrls: array_filter([$this->asset('css/ucp.css')]),
        );
    }

    public function avatarUrl(string $name): string
    {
        if (
            preg_match(
                '/^(?:rookie_avatar_[1-9][0-9]*|staff_[1-9][0-9]*)\.(?:gif|jpe?g|png)$/',
                $name,
            ) !== 1
        ) {
            return '';
        }

        return $this->asset('images/avatar/' . $name);
    }

    /** @return array<string, mixed> */
    private function sharedData(string $active): array
    {
        $account = $this->account->current();

        return [
            'navigation' => $this->navigation($active),
            'navigationLabel' => (string) lang('Ucp.userPanel'),
            'navigationAvatarUrl' => $account['avatarUrl'],
            'navigationAvatarPageUrl' => site_url('ucp/avatar'),
            'navigationAvatarAlt' => (string) lang('Ucp.changeAvatar'),
        ];
    }

    /**
     * @return list<array{
     *     label: string,
     *     description: string,
     *     url: string,
     *     iconClass: string,
     *     group: int,
     *     groupStart: bool,
     *     active: bool
     * }>
     */
    private function navigation(string $active): array
    {
        try {
            $rows = $this->navigation->all(true);
        } catch (Throwable $exception) {
            log_message('error', 'UCP navigation could not be loaded: {message}', [
                'message' => $exception->getMessage(),
            ]);

            return [];
        }

        $locale = service('request')->getLocale();
        $currentPath = trim(service('request')->getUri()->getPath(), '/');
        $navigation = [];
        $bestActive = null;
        $bestLength = -1;
        $lastGroup = null;
        foreach ($rows as $row) {
            if (!$this->allowed($row)) {
                continue;
            }
            $link = trim((string) ($row['link'] ?? ''));
            $url = $this->navigationUrl($link);
            if ($url === null) {
                continue;
            }
            $path = str_starts_with($link, 'https://') ? null : trim($link, '/');
            $index = count($navigation);
            $label = JsonTranslations::value((string) ($row['name'] ?? ''), $locale);
            if ($label === '') {
                continue;
            }
            $group = max(1, (int) ($row['group'] ?? 1));
            $navigation[] = [
                'label' => $label,
                'description' => JsonTranslations::value((string) ($row['description'] ?? ''), $locale),
                'url' => $url,
                'iconClass' => NavigationIconCatalog::cssClass($row['icon'] ?? ''),
                'group' => $group,
                'groupStart' => $lastGroup !== null && $lastGroup !== $group,
                'active' => false,
            ];
            $lastGroup = $group;
            if ($path !== null && $this->isActive($currentPath, $path, $active) && strlen($path) > $bestLength) {
                $bestActive = $index;
                $bestLength = strlen($path);
            }
        }
        if ($bestActive !== null) {
            $navigation[$bestActive]['active'] = true;
        }

        return $navigation;
    }

    /** @param array<string, mixed> $row */
    private function allowed(array $row): bool
    {
        $module = trim((string) ($row['permissionModule'] ?? ''));
        $permission = trim((string) ($row['permission'] ?? ''));
        if ($module === '' && $permission === '') {
            return true;
        }
        if ($module === '' || $permission === '') {
            return false;
        }

        try {
            return $this->authorization->isGranted(new Permission($module, $permission));
        } catch (Throwable) {
            return false;
        }
    }

    private function navigationUrl(string $link): ?string
    {
        if (str_starts_with($link, 'https://')) {
            $parts = parse_url($link);

            return filter_var($link, FILTER_VALIDATE_URL) !== false
                && is_array($parts)
                && is_string($parts['host'] ?? null)
                && ($parts['host'] ?? '') !== ''
                && !isset($parts['user'])
                && !isset($parts['pass'])
                ? $link
                : null;
        }
        if (
            str_contains($link, '..')
            || str_contains($link, '//')
            || preg_match('#^[A-Za-z0-9][A-Za-z0-9_/?=&%.~-]*$#', $link) !== 1
        ) {
            return null;
        }

        return site_url(ltrim($link, '/'));
    }

    private function isActive(string $currentPath, string $targetPath, string $active): bool
    {
        $currentPath = trim($currentPath, '/');
        $targetPath = trim($targetPath, '/');
        if ($currentPath === $targetPath || str_starts_with($currentPath, $targetPath . '/')) {
            return true;
        }

        $fallbacks = [
            'overview' => 'ucp',
            'settings' => 'ucp/settings',
            'security' => 'ucp/security',
            'avatar' => 'ucp/avatar',
            'expansion' => 'ucp/expansion',
        ];

        return ($fallbacks[$active] ?? '') === $targetPath;
    }

    private function asset(string $path): string
    {
        try {
            return $this->assets->module('ucp', $path);
        } catch (Throwable) {
            if ($this->assetsSynchronized) {
                return '';
            }

            $this->assetsSynchronized = true;
            try {
                $this->modules->syncEnabled('ucp');

                return $this->assets->module('ucp', $path);
            } catch (Throwable) {
                return '';
            }
        }
    }
}
