<?php

namespace Modules\Store\Infrastructure;

use CodeIgniter\Cache\CacheInterface;
use CodeIgniter\Database\BaseConnection;
use FusionGen\Localization\JsonTranslations;
use FusionGen\Themes\NavigationIconCatalog;
use RuntimeException;

/** Owns the existing store_items and store_groups catalogue tables. */
final class StoreCatalogRepository
{
    private const CACHE_KEY_PREFIX = 'store_catalog_v8_';
    private const LOCALES = ['en', 'fr', 'es', 'ro', 'de'];

    public function __construct(
        private readonly BaseConnection $database,
        private readonly CacheInterface $cache,
    ) {
    }

    /** @return list<array<string, mixed>> */
    public function catalogue(int $cacheSeconds): array
    {
        $locale = $this->locale();
        $cacheKey = self::CACHE_KEY_PREFIX . $locale;
        if ($cacheSeconds > 0) {
            $cached = $this->cache->get($cacheKey);
            if (is_array($cached)) {
                return $cached;
            }
        }

        $rows = $this->database->table('store_items AS i')
            ->select(
                'i.*, g.parent_id AS group_parent_id, g.title AS group_title, '
                . 'g.icon AS group_icon, COALESCE(g.orderNumber, 2147483647) AS group_order, '
                . 'parent.title AS category_title, parent.icon AS category_icon, '
                . 'COALESCE(parent.orderNumber, g.orderNumber, 2147483647) AS category_order',
            )
            ->join('store_groups AS g', 'g.id = i.group', 'left')
            ->join('store_groups AS parent', 'parent.id = g.parent_id', 'left')
            ->orderBy('category_order', 'ASC')
            ->orderBy('group_order', 'ASC')
            ->orderBy('i.group', 'ASC')
            ->orderBy('i.id', 'ASC')
            ->get()
            ->getResultArray();
        $items = array_map(fn (array $row): array => $this->normalize($row, $locale), $rows);
        // An empty catalogue must be checked again on the next request: SQL imports
        // bypass the repository methods that normally invalidate this cache.
        if ($cacheSeconds > 0 && $items !== []) {
            $this->cache->save($cacheKey, $items, $cacheSeconds);
        }

        return $items;
    }

    /** @return list<array<string, mixed>> */
    public function allItems(): array
    {
        return array_map(
            fn (array $row): array => $this->normalize($row, $this->locale()),
            $this->database->table('store_items')->orderBy('id', 'DESC')->get()->getResultArray(),
        );
    }

    /** @param list<int> $ids
     *  @return array<int, array<string, mixed>>
     */
    public function byIds(array $ids): array
    {
        $ids = array_values(array_unique(array_filter($ids, static fn (int $id): bool => $id > 0)));
        if ($ids === []) {
            return [];
        }

        $items = [];
        foreach ($this->database->table('store_items')->whereIn('id', $ids)->get()->getResultArray() as $row) {
            $item = $this->normalize($row, $this->locale());
            $items[$item['id']] = $item;
        }

        return $items;
    }

    /** @return array<string, mixed>|null */
    public function item(int $id): ?array
    {
        $row = $this->database->table('store_items')->where('id', $id)->limit(1)->get()->getRowArray();

        return is_array($row) ? $this->normalize($row, $this->locale()) : null;
    }

    /**
     * @return list<array{
     *     id: int,
     *     parent_id: int,
     *     title: string,
     *     titleTranslations: array<string, string>,
     *     icon: string,
     *     order: int
     * }>
     */
    public function groups(): array
    {
        $locale = $this->locale();

        return array_map(static fn (array $row): array => [
            'id' => (int) $row['id'],
            'parent_id' => (int) ($row['parent_id'] ?? 0),
            'title' => JsonTranslations::value((string) $row['title'], $locale),
            'titleTranslations' => JsonTranslations::decode((string) $row['title']),
            'icon' => NavigationIconCatalog::normalize($row['icon'] ?? ''),
            'order' => (int) $row['orderNumber'],
        ], $this->database->table('store_groups')
            ->orderBy('orderNumber', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray());
    }

    /**
     * @return array{
     *     id: int,
     *     parent_id: int,
     *     title: string,
     *     titleTranslations: array<string, string>,
     *     icon: string,
     *     order: int
     * }|null
     */
    public function group(int $id): ?array
    {
        $row = $this->database->table('store_groups')->where('id', $id)->limit(1)->get()->getRowArray();
        if (!is_array($row)) {
            return null;
        }

        return [
            'id' => (int) $row['id'],
            'parent_id' => (int) ($row['parent_id'] ?? 0),
            'title' => JsonTranslations::value((string) $row['title'], $this->locale()),
            'titleTranslations' => JsonTranslations::decode((string) $row['title']),
            'icon' => NavigationIconCatalog::normalize($row['icon'] ?? ''),
            'order' => (int) $row['orderNumber'],
        ];
    }

    /** @param array<string, int|string> $data */
    public function createItem(array $data): int
    {
        if (!$this->database->table('store_items')->insert($data)) {
            throw new RuntimeException('The store item could not be created.');
        }
        $this->invalidate();

        $id = (int) $this->database->insertID();
        if ($id <= 0) {
            throw new RuntimeException('The store item ID could not be determined.');
        }

        return $id;
    }

    /** @param array<string, int|string> $data */
    public function updateItem(int $id, array $data): bool
    {
        $updated = $this->database->table('store_items')->where('id', $id)->update($data);
        if (!$updated) {
            throw new RuntimeException('The store item could not be updated.');
        }
        $this->invalidate();

        return $updated;
    }

    public function deleteItem(int $id): bool
    {
        $deleted = $this->database->table('store_items')->where('id', $id)->delete();
        if (!$deleted) {
            throw new RuntimeException('The store item could not be deleted.');
        }
        $this->invalidate();

        return $deleted;
    }

    public function createGroup(string $title, string $icon, int $order, int $parentId): int
    {
        if (!$this->database->table('store_groups')->insert([
            'title' => $title,
            'parent_id' => $parentId > 0 ? $parentId : null,
            'icon' => NavigationIconCatalog::normalize($icon),
            'orderNumber' => $order,
        ])) {
            throw new RuntimeException('The store group could not be created.');
        }
        $this->invalidate();

        $id = (int) $this->database->insertID();
        if ($id <= 0) {
            throw new RuntimeException('The store group ID could not be determined.');
        }

        return $id;
    }

    public function updateGroup(int $id, string $title, string $icon, int $order, int $parentId): bool
    {
        $updated = $this->database->table('store_groups')
            ->where('id', $id)
            ->update([
                'title' => $title,
                'parent_id' => $parentId > 0 ? $parentId : null,
                'icon' => NavigationIconCatalog::normalize($icon),
                'orderNumber' => $order,
            ]);
        if (!$updated) {
            throw new RuntimeException('The store group could not be updated.');
        }
        $this->invalidate();

        return $updated;
    }

    public function deleteGroup(int $id): bool
    {
        if (!$this->database->transBegin()) {
            throw new RuntimeException('The store group deletion transaction could not start.');
        }
        try {
            $groupIds = [$id];
            $children = $this->database->table('store_groups')
                ->select('id')
                ->where('parent_id', $id)
                ->get()
                ->getResultArray();
            foreach ($children as $child) {
                $childId = (int) ($child['id'] ?? 0);
                if ($childId > 0) {
                    $groupIds[] = $childId;
                }
            }
            if (
                !$this->database->table('store_items')->whereIn('group', $groupIds)->delete()
                || !$this->database->table('store_groups')->whereIn('id', array_reverse($groupIds))->delete()
                || !$this->database->transComplete()
            ) {
                throw new RuntimeException('The store group could not be deleted.');
            }
        } catch (\Throwable $exception) {
            $this->database->transRollback();
            throw $exception;
        }
        $this->invalidate();

        return true;
    }

    public function hasChildren(int $id): bool
    {
        return $this->database->table('store_groups')
            ->where('parent_id', $id)
            ->limit(1)
            ->countAllResults() > 0;
    }

    private function invalidate(): void
    {
        foreach (self::LOCALES as $locale) {
            $this->cache->delete(self::CACHE_KEY_PREFIX . $locale);
        }
    }

    /** @param array<string, mixed> $row
     *  @return array<string, mixed>
     */
    private function normalize(array $row, string $locale): array
    {
        $query = trim((string) ($row['query'] ?? ''));
        $command = trim((string) ($row['command'] ?? ''));

        return [
            'id' => (int) ($row['id'] ?? 0),
            'type' => $query !== '' ? 'query' : ($command !== '' ? 'command' : 'item'),
            'item_ids' => trim((string) ($row['itemid'] ?? '')),
            'name' => JsonTranslations::value((string) ($row['name'] ?? ''), $locale),
            'nameTranslations' => JsonTranslations::decode((string) ($row['name'] ?? '')),
            'quality' => max(0, min(7, (int) ($row['quality'] ?? 0))),
            'vp_price' => max(0, (int) ($row['vp_price'] ?? 0)),
            'dp_price' => max(0, (int) ($row['dp_price'] ?? 0)),
            'realm_id' => (int) ($row['realm'] ?? 0),
            'description' => JsonTranslations::value((string) ($row['description'] ?? ''), $locale),
            'descriptionTranslations' => JsonTranslations::decode((string) ($row['description'] ?? '')),
            'icon' => preg_match('/^[A-Za-z0-9_-]+$/', (string) ($row['icon'] ?? '')) === 1
                ? (string) $row['icon']
                : 'inv_misc_questionmark',
            'group_id' => (int) ($row['group'] ?? 0),
            'category_id' => (int) ($row['group_parent_id'] ?? 0) > 0
                ? (int) $row['group_parent_id']
                : (int) ($row['group'] ?? 0),
            'group_title' => JsonTranslations::value((string) ($row['group_title'] ?? ''), $locale),
            'group_icon' => NavigationIconCatalog::normalize($row['group_icon'] ?? ''),
            'group_order' => (int) ($row['group_order'] ?? 0),
            'category_title' => JsonTranslations::value(
                (string) (($row['group_parent_id'] ?? 0) > 0
                    ? ($row['category_title'] ?? '')
                    : ($row['group_title'] ?? '')),
                $locale,
            ),
            'category_icon' => NavigationIconCatalog::normalize(
                ($row['group_parent_id'] ?? 0) > 0
                    ? ($row['category_icon'] ?? '')
                    : ($row['group_icon'] ?? ''),
            ),
            'category_order' => (int) ($row['category_order'] ?? 0),
            'query' => $query,
            'query_database' => (string) ($row['query_database'] ?? ''),
            'query_need_character' => (int) ($row['query_need_character'] ?? 0) === 1,
            'command' => $command,
            'command_need_character' => (int) ($row['command_need_character'] ?? 0) === 1,
            'require_character_offline' => (int) ($row['require_character_offline'] ?? 0) === 1,
            'tooltip' => (int) ($row['tooltip'] ?? 0) === 1,
        ];
    }

    private function locale(): string
    {
        $locale = strtolower(substr(service('request')->getLocale(), 0, 2));

        return in_array($locale, self::LOCALES, true) ? $locale : 'en';
    }
}
