<?php

namespace FusionGen\Themes;

use CodeIgniter\Cache\CacheInterface;
use CodeIgniter\Database\BaseConnection;
use FusionGen\Localization\JsonTranslations;
use Throwable;

/** Reads and safely normalizes operator-managed theme navigation. */
final class ThemeNavigationRepository
{
    private const CACHE_KEY = 'theme_navigation_rows';
    private const CACHE_TTL = 300;

    public function __construct(
        private readonly BaseConnection $database,
        private readonly ThemeNavigationAccessPolicy $access,
        private readonly CacheInterface $cache,
    ) {
    }

    /**
     * @return array{
     *     top: list<array<string, mixed>>,
     *     side: list<array<string, mixed>>,
     *     bottom: list<array<string, mixed>>
     * }
     */
    public function all(string $locale, string $currentPath): array
    {
        $positions = ['top' => [], 'side' => [], 'bottom' => []];

        try {
            $rows = $this->rows();
        } catch (Throwable $exception) {
            log_message('error', 'Theme navigation could not be loaded: {message}', [
                'message' => $exception->getMessage(),
            ]);

            return $positions;
        }
        $visibility = $this->access->canViewMany(array_column($rows, 'permission'));

        foreach ($rows as $row) {
            $position = is_string($row['side'] ?? null) ? $row['side'] : '';
            if (
                !isset($positions[$position])
                || !$this->access->canView($row['permission'] ?? null, $visibility)
            ) {
                continue;
            }

            $url = $this->url((string) ($row['link'] ?? ''));
            if ($url === null) {
                continue;
            }

            $path = $this->relativePath((string) ($row['link'] ?? ''));
            $positions[$position][] = [
                'id' => max(0, (int) ($row['id'] ?? 0)),
                'name' => $this->localized((string) ($row['name'] ?? ''), $locale),
                'icon' => NavigationIconCatalog::normalize($row['icon'] ?? ''),
                'iconClass' => NavigationIconCatalog::cssClass($row['icon'] ?? ''),
                'url' => $url,
                'active' => $path !== null && $this->isActive($currentPath, $path),
                'dropdown' => strtoupper((string) ($row['lrd'] ?? '')) === 'D',
                'dropdownId' => max(0, (int) ($row['dropdown_id'] ?? 0)),
                'children' => [],
            ];
        }

        $positions['top'] = $this->nest($positions['top']);

        return $positions;
    }

    /** @return list<array<string, mixed>> */
    private function rows(): array
    {
        $cached = $this->cache->get(self::CACHE_KEY);
        if (is_array($cached)) {
            return array_values(array_filter($cached, 'is_array'));
        }

        $rows = $this->database->table('menu')
            ->select('*')
            ->whereIn('side', ['top', 'side', 'bottom'])
            ->orderBy('order', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
        $this->cache->save(self::CACHE_KEY, $rows, self::CACHE_TTL);

        return $rows;
    }

    private function url(string $value): ?string
    {
        $value = trim($value);
        if ($value === '#') {
            return '#';
        }
        if (preg_match('#^https?://#i', $value) === 1) {
            return filter_var($value, FILTER_VALIDATE_URL) !== false ? $value : null;
        }

        $path = $this->relativePath($value);

        return $path === null ? null : site_url($path);
    }

    private function relativePath(string $value): ?string
    {
        $path = trim($value);
        if ($path === '' || $path === '#') {
            return $path === '' ? '' : null;
        }
        if (preg_match('#^https?://#i', $path) === 1) {
            return null;
        }

        $path = ltrim($path, '/');
        if (
            str_contains($path, '..')
            || preg_match('#^[A-Za-z0-9][A-Za-z0-9_/-]*(?:\?[A-Za-z0-9_.~=&%-]*)?$#', $path) !== 1
        ) {
            return null;
        }

        return $path;
    }

    private function isActive(string $currentPath, string $targetPath): bool
    {
        $currentPath = trim($currentPath, '/');
        $targetPath = trim($targetPath, '/');

        return $currentPath === $targetPath
            || ($targetPath !== '' && str_starts_with($currentPath, $targetPath . '/'));
    }

    private function localized(string $value, string $locale): string
    {
        return JsonTranslations::value($value, $locale);
    }

    /**
     * @param list<array<string, mixed>> $items
     * @return list<array<string, mixed>>
     */
    private function nest(array $items): array
    {
        $children = [];
        foreach ($items as $item) {
            $parentId = (int) $item['dropdownId'];
            if ($parentId > 0) {
                $children[$parentId][] = $item;
            }
        }

        $menu = [];
        foreach ($items as $item) {
            if ((int) $item['dropdownId'] > 0) {
                continue;
            }
            $item['children'] = $children[(int) $item['id']] ?? [];
            $menu[] = $item;
        }

        return $menu;
    }
}
