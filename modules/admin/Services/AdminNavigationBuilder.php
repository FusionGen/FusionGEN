<?php

declare(strict_types=1);

namespace Modules\Admin\Services;

use CodeIgniter\Router\Router;
use FusionGen\Authorization\AuthorizationService;
use FusionGen\Authorization\Permission;
use FusionGen\Modules\ModuleRuntimeRegistry;

/** Builds the permission-filtered navigation for the current administration request. */
final class AdminNavigationBuilder
{
    public function __construct(
        private readonly ModuleRuntimeRegistry $runtime,
        private readonly AuthorizationService $authorization,
        private readonly Router $router,
    ) {
    }

    /**
     * @return list<array{
     *     id: string,
     *     label: string,
     *     icon: string,
     *     iconClass: string,
     *     active: bool,
     *     direct: bool,
     *     links: list<array<string, mixed>>
     * }>
     */
    public function build(): array
    {
        $directItems = [];
        $sections = [];
        $groupIndexes = [];

        foreach ($this->runtime->enabled() as $module) {
            $slug = $module['slug'];
            foreach (($module['manifest']['admin'] ?? []) as $section) {
                $links = $this->authorizedLinks($slug, $section['links']);
                foreach ($links as $index => $link) {
                    if (($link['direct'] ?? false) !== true) {
                        continue;
                    }

                    $directItems[] = [
                        'id' => 'admin-nav-direct-' . count($directItems),
                        'label' => $link['label'],
                        'icon' => $link['icon'],
                        'iconClass' => $link['iconClass'],
                        'links' => [$link],
                        'active' => false,
                        'direct' => true,
                    ];
                    unset($links[$index]);
                }

                $links = array_values($links);
                if ($links === []) {
                    continue;
                }

                // Explicit stable groups merge module contributions, never translated labels.
                $group = $section['group'] ?? null;
                if ($group !== null && isset($groupIndexes[$group])) {
                    $index = $groupIndexes[$group];
                    $sections[$index]['links'] = [...$sections[$index]['links'], ...$links];
                    continue;
                }
                if ($group !== null) {
                    $groupIndexes[$group] = count($sections);
                }

                $sections[] = [
                    'id' => 'admin-nav-section-' . count($sections),
                    'label' => (string) lang($section['label']),
                    'icon' => $section['icon'],
                    'iconClass' => $this->iconClass((string) $section['icon']),
                    'links' => $links,
                    'active' => false,
                    'direct' => false,
                ];
            }
        }

        $sections = [...$directItems, ...$sections];
        $this->markActiveLink($sections);

        return $sections;
    }

    /**
     * @param list<array<string, mixed>> $links
     * @return list<array<string, mixed>>
     */
    private function authorizedLinks(string $module, array $links): array
    {
        $authorized = [];
        foreach ($links as $link) {
            if (!$this->authorization->isGranted(new Permission(
                $module,
                $link['permission'],
            ))) {
                continue;
            }

            $path = route_to($link['route']);
            if (!is_string($path) || $path === '') {
                continue;
            }

            $authorized[] = [
                'label' => (string) lang($link['label']),
                'icon' => $link['icon'],
                'iconClass' => $this->iconClass((string) $link['icon']),
                'url' => site_url($path),
                'path' => trim($path, '/'),
                'active' => false,
                'direct' => $module === 'admin'
                    && ($link['route'] ?? null) === 'admin.dashboard',
            ];
        }

        return $authorized;
    }

    private function iconClass(string $icon): string
    {
        $icon = strtolower(trim($icon));
        if (preg_match('/^bx(?:s|l)?-[a-z0-9-]+$/', $icon) === 1) {
            return $icon;
        }

        return match ($icon) {
            'activity', 'gauge' => 'bx-pulse',
            'archive' => 'bx-archive',
            'boxes-stacked', 'cubes' => 'bx-package',
            'cart-shopping' => 'bx-cart-alt',
            'columns', 'layout' => 'bx-layout',
            'dashboard' => 'bx-home-alt',
            'database' => 'bx-data',
            'download' => 'bx-download',
            'file-lines', 'file-text' => 'bx-file',
            'gear', 'screwdriver-wrench', 'sliders' => 'bx-cog',
            'hand-holding-dollar', 'receipt' => 'bx-dollar-circle',
            'image', 'rectangle-ad' => 'bx-image',
            'list', 'menu' => 'bx-list-ul',
            'location-crosshairs', 'map' => 'bx-map',
            'lock', 'shield' => 'bx-shield',
            'mail', 'messages' => 'bx-envelope',
            'newspaper' => 'bx-news',
            'palette' => 'bx-palette',
            'poll' => 'bx-poll',
            'server' => 'bx-server',
            'sitemap' => 'bx-sitemap',
            'store' => 'bx-store',
            'tags' => 'bx-purchase-tag',
            'user' => 'bx-user',
            'users' => 'bx-group',
            default => 'bx-circle',
        };
    }

    /** @param list<array<string, mixed>> $sections */
    private function markActiveLink(array &$sections): void
    {
        $matchedRoute = $this->router->getMatchedRoute();
        $currentPath = is_array($matchedRoute) && is_string($matchedRoute[0] ?? null)
            ? trim(preg_replace('/\([^)]*\)/', '', $matchedRoute[0]) ?? '', '/')
            : '';
        $bestSection = null;
        $bestLink = null;
        $bestLength = -1;

        foreach ($sections as $sectionIndex => $section) {
            foreach ($section['links'] as $linkIndex => $link) {
                $path = $link['path'];
                if (
                    ($currentPath === $path || str_starts_with($currentPath, $path . '/'))
                    && strlen($path) > $bestLength
                ) {
                    $bestSection = $sectionIndex;
                    $bestLink = $linkIndex;
                    $bestLength = strlen($path);
                }
            }
        }

        if ($bestSection !== null && $bestLink !== null) {
            $sections[$bestSection]['active'] = true;
            $sections[$bestSection]['links'][$bestLink]['active'] = true;
        }
    }
}
