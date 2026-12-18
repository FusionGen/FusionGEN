<?php

declare(strict_types=1);

namespace FusionGen\Themes;

/** Resolves theme-configured account links through the normal module and ACL guard. */
final class ThemeAccountMenu
{
    /** @return list<array{module: string, label: string, url: string}> */
    public static function links(array $configuration, callable $canAccess, callable $urlFor): array
    {
        $items = $configuration['account_menu_links'] ?? [];
        if (!is_array($items) || count($items) > 24) {
            return [];
        }

        $links = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $module = $item['module'] ?? null;
            $permission = $item['permission'] ?? 'view';
            $path = $item['path'] ?? $module;
            $label = $item['label'] ?? null;
            if (!is_string($module) || preg_match('/\A[a-z][a-z0-9_]*\z/', $module) !== 1
                || !is_string($permission) || preg_match('/\A[a-z][a-z0-9_]*\z/', $permission) !== 1
                || !is_string($path) || preg_match('~\A[a-z0-9_-]+(?:/[a-z0-9_-]+)*\z~', $path) !== 1
                || !is_string($label) || preg_match('/\A[A-Za-z][A-Za-z0-9_]*\.[A-Za-z][A-Za-z0-9_]*\z/', $label) !== 1
                || !$canAccess($module, $permission)) {
                continue;
            }
            $links[] = ['module' => $module, 'label' => $label, 'url' => $urlFor($path)];
        }

        return $links;
    }
}
