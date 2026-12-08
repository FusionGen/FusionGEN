<?php

declare(strict_types=1);

namespace Modules\Changelog\Infrastructure;

use CodeIgniter\Cache\CacheInterface;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Database\BaseConnection;
use FusionGen\Localization\JsonTranslations;
use RuntimeException;

final class ChangelogRepository
{
    private const PUBLIC_ROWS_CACHE_KEY = 'changelog_public_rows_v2';
    private const CATEGORIES_CACHE_KEY = 'changelog_categories_v2';
    private const CACHE_TTL = 300;
    private const PUBLIC_ROW_LIMIT = 100;

    public function __construct(
        private readonly BaseConnection $database,
        private readonly CacheInterface $cache,
    ) {
    }

    /** @return list<array<string, mixed>> */
    public function latest(int $limit): array
    {
        return array_slice(
            $this->publicRows(),
            0,
            max(0, min(self::PUBLIC_ROW_LIMIT, $limit)),
        );
    }

    /** @return list<array<string, mixed>> */
    public function all(): array
    {
        return array_map($this->localizeChange(...), $this->query()->get()->getResultArray());
    }

    /** @return list<array<string, mixed>> */
    public function categories(): array
    {
        $cached = $this->cache->get(self::CATEGORIES_CACHE_KEY);
        if (is_array($cached)) {
            return array_map($this->localizeCategory(...), array_values(array_filter($cached, 'is_array')));
        }

        $query = $this->database->table('changelog_type')
            ->select('*')
            ->orderBy('id', 'ASC');
        if ($this->database->fieldExists('system_key', 'changelog_type')) {
            $query->where('system_key IS NULL', null, false);
        }
        $categories = $query->get()->getResultArray();
        $this->cache->save(self::CATEGORIES_CACHE_KEY, $categories, self::CACHE_TTL);

        return array_map($this->localizeCategory(...), $categories);
    }

    public function categoryExists(int $id): bool
    {
        return $this->category($id) !== null;
    }

    /** @return array<string, mixed>|null */
    public function category(int $id): ?array
    {
        foreach ($this->categories() as $category) {
            if ((int) ($category['id'] ?? 0) === $id) {
                return $category;
            }
        }

        return null;
    }

    public function changeExists(int $id): bool
    {
        return $this->change($id) !== null;
    }

    /** @return array<string, mixed>|null */
    public function change(int $id): ?array
    {
        $row = $this->query()
            ->where('changes.change_id', $id)
            ->limit(1)
            ->get()
            ->getRowArray();

        return is_array($row) ? $this->localizeChange($row) : null;
    }

    /** @param string|array<string, string> $name */
    public function createCategory(string|array $name): int
    {
        $translations = is_array($name) ? $name : ['en' => $name];
        $this->database->table('changelog_type')->insert([
            'typeName' => $translations['en'],
            'name_i18n' => JsonTranslations::encode($translations),
        ]);
        $this->invalidate(true);

        return (int) $this->database->insertID();
    }

    /** @param array<string, string> $name */
    public function updateCategory(int $id, array $name): bool
    {
        if (!$this->categoryExists($id)) {
            return false;
        }

        $updated = $this->database->table('changelog_type')
            ->where('id', $id)
            ->update([
                'typeName' => $name['en'],
                'name_i18n' => JsonTranslations::encode($name),
            ]);
        if ($updated) {
            $this->invalidate(true);
        }

        return $updated;
    }

    public function deleteCategory(int $id): bool
    {
        if (!$this->categoryExists($id)) {
            return false;
        }

        $this->database->transStart();
        $this->database->table('changelog')->where('type', $id)->delete();
        $this->database->table('changelog_type')->where('id', $id)->delete();
        $this->database->transComplete();
        if ($this->database->transStatus() === false) {
            throw new RuntimeException('Changelog category could not be deleted.');
        }
        $this->invalidate(true);

        return true;
    }

    /** @param string|array<string, string> $message */
    public function createChange(int $categoryId, string|array $message, string $author): int
    {
        $translations = is_array($message) ? $message : ['en' => $message];
        $this->database->table('changelog')->insert([
            'changelog' => $translations['en'],
            'message_i18n' => JsonTranslations::encode($translations),
            'author' => $author,
            'type' => $categoryId,
            'time' => time(),
        ]);
        $this->invalidate();

        return (int) $this->database->insertID();
    }

    /** @param array<string, string> $message */
    public function updateChange(int $id, int $categoryId, array $message): bool
    {
        if (!$this->changeExists($id) || !$this->categoryExists($categoryId)) {
            return false;
        }

        $data = [
            'type' => $categoryId,
            'changelog' => $message['en'],
            'message_i18n' => JsonTranslations::encode($message),
        ];
        $updated = $this->database->table('changelog')
            ->where('change_id', $id)
            ->update($data);
        if ($updated) {
            $this->invalidate();
        }

        return $updated;
    }

    public function deleteChange(int $id): bool
    {
        if (!$this->changeExists($id)) {
            return false;
        }

        $deleted = $this->database->table('changelog')
            ->where('change_id', $id)
            ->delete();
        if ($deleted) {
            $this->invalidate();
        }

        return $deleted;
    }

    /** @return list<array<string, mixed>> */
    private function publicRows(): array
    {
        $cached = $this->cache->get(self::PUBLIC_ROWS_CACHE_KEY);
        if (is_array($cached)) {
            return array_map($this->localizeChange(...), array_values(array_filter($cached, 'is_array')));
        }

        $rows = $this->query()
            ->limit(self::PUBLIC_ROW_LIMIT)
            ->get()
            ->getResultArray();
        $this->cache->save(self::PUBLIC_ROWS_CACHE_KEY, $rows, self::CACHE_TTL);

        return array_map($this->localizeChange(...), $rows);
    }

    private function query(): BaseBuilder
    {
        $query = $this->database->table('changelog changes')
            ->select('changes.*, categories.typeName, categories.name_i18n')
            ->join('changelog_type categories', 'categories.id = changes.type')
            ->orderBy('changes.time', 'DESC');

        // Existing installations may still contain branch-specific, private entries.
        if ($this->database->fieldExists('source_module', 'changelog')) {
            $query->where('changes.source_module IS NULL', null, false);
        }
        if ($this->database->fieldExists('system_key', 'changelog_type')) {
            $query->where('categories.system_key IS NULL', null, false);
        }

        return $query;
    }

    private function invalidate(bool $categories = false): void
    {
        $this->cache->delete(self::PUBLIC_ROWS_CACHE_KEY);
        if ($categories) {
            $this->cache->delete(self::CATEGORIES_CACHE_KEY);
        }
    }

    /** @param array<string, mixed> $row
     *  @return array<string, mixed>
     */
    private function localizeCategory(array $row): array
    {
        $row['typeName'] = JsonTranslations::value(
            (string) ($row['name_i18n'] ?? $row['typeName'] ?? ''),
            service('request')->getLocale(),
        );

        return $row;
    }

    /** @param array<string, mixed> $row
     *  @return array<string, mixed>
     */
    private function localizeChange(array $row): array
    {
        $row = $this->localizeCategory($row);
        $row['changelog'] = JsonTranslations::value(
            (string) ($row['message_i18n'] ?? $row['changelog'] ?? ''),
            service('request')->getLocale(),
        );

        return $row;
    }
}
