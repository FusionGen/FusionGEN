<?php

declare(strict_types=1);

namespace Modules\SideboxSpotlight\Infrastructure;

use CodeIgniter\Cache\CacheInterface;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\BaseResult;
use FusionGen\Localization\JsonTranslations;
use RuntimeException;
use Throwable;

/** Bounded spotlight persistence with structured-data caching and atomic ordering. */
final class SpotlightRepository
{
    private const CACHE_KEY = 'sidebox_spotlight_rows_v1';
    private const MAX_ITEMS = 100;

    public function __construct(
        private readonly BaseConnection $database,
        private readonly CacheInterface $cache,
        private readonly int $cacheSeconds,
    ) {
    }

    /** @return list<array<string, mixed>> */
    public function all(int $limit = self::MAX_ITEMS): array
    {
        $limit = max(1, min(self::MAX_ITEMS, $limit));
        if ($this->cacheEnabled()) {
            try {
                $cached = $this->cache->get(self::CACHE_KEY);
                if (is_array($cached)) {
                    return array_slice($this->validRows($cached), 0, $limit);
                }
            } catch (Throwable $exception) {
                $this->cacheFailure('read', $exception);
            }
        }

        $rows = $this->rows(
            $this->database->table('sideboxes_spotlight')
                ->select('*')
                ->orderBy('order', 'ASC')
                ->orderBy('id', 'ASC')
                ->limit(self::MAX_ITEMS)
                ->get(),
        );
        if ($this->cacheEnabled()) {
            try {
                $this->cache->save(self::CACHE_KEY, $rows, $this->cacheSeconds);
            } catch (Throwable $exception) {
                $this->cacheFailure('write', $exception);
            }
        }

        return array_slice($rows, 0, $limit);
    }

    /** @return list<array<string, mixed>> */
    public function localized(string $locale, int $limit): array
    {
        $items = [];
        foreach ($this->all($limit) as $row) {
            $id = (int) ($row['id'] ?? 0);
            if ($id <= 0) {
                continue;
            }
            $items[] = [
                'id' => $id,
                'image' => (string) ($row['image'] ?? ''),
                'title' => JsonTranslations::value((string) ($row['title'] ?? ''), $locale),
                'contents' => JsonTranslations::value((string) ($row['contents'] ?? ''), $locale),
            ];
        }

        return $items;
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        $result = $this->database->table('sideboxes_spotlight')
            ->select('*')
            ->where('id', $id)
            ->limit(1)
            ->get();
        if (!$result instanceof BaseResult) {
            throw new RuntimeException('The spotlight query failed.');
        }
        $row = $result->getRowArray();

        return is_array($row) ? $row : null;
    }

    /** @param array{image: string, title: string, contents: string} $data */
    public function create(array $data): int
    {
        $this->begin();
        try {
            $rows = $this->lockedRows();
            if (count($rows) >= self::MAX_ITEMS) {
                throw new RuntimeException('The spotlight item limit has been reached.');
            }
            $this->resequence($rows);
            $data['order'] = (count($rows) + 1) * 10;
            if (!$this->database->table('sideboxes_spotlight')->insert($data)) {
                throw new RuntimeException('The spotlight could not be created.');
            }
            $id = (int) $this->database->insertID();
            if ($id <= 0 || !$this->database->transCommit()) {
                throw new RuntimeException('The spotlight creation transaction failed.');
            }
        } catch (Throwable $exception) {
            $this->database->transRollback();
            throw $exception;
        }

        $this->invalidate();

        return $id;
    }

    /** @param array{image: string, title: string, contents: string} $data */
    public function update(int $id, array $data): bool
    {
        if ($id <= 0) {
            return false;
        }
        $updated = $this->database->table('sideboxes_spotlight')
            ->where('id', $id)
            ->update($data);
        if ($updated) {
            $this->invalidate();
        }

        return $updated;
    }

    public function delete(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }
        $deleted = $this->database->table('sideboxes_spotlight')
            ->where('id', $id)
            ->delete();
        if ($deleted) {
            $this->invalidate();
        }

        return $deleted;
    }

    public function move(int $id, string $direction): bool
    {
        if ($id <= 0 || !in_array($direction, ['up', 'down'], true)) {
            return false;
        }

        $this->begin();
        try {
            $rows = $this->lockedRows();
            $index = array_search($id, array_map(
                static fn (array $row): int => (int) ($row['id'] ?? 0),
                $rows,
            ), true);
            $target = is_int($index) ? $index + ($direction === 'up' ? -1 : 1) : -1;
            if (!is_int($index) || !isset($rows[$target])) {
                $this->database->transRollback();

                return false;
            }

            $this->resequence($rows);
            $currentOrder = ($index + 1) * 10;
            $targetOrder = ($target + 1) * 10;
            $first = $this->database->table('sideboxes_spotlight')
                ->where('id', $id)
                ->update(['order' => $targetOrder]);
            $second = $this->database->table('sideboxes_spotlight')
                ->where('id', (int) $rows[$target]['id'])
                ->update(['order' => $currentOrder]);
            if (!$first || !$second || !$this->database->transCommit()) {
                throw new RuntimeException('The spotlight ordering transaction failed.');
            }
        } catch (Throwable $exception) {
            $this->database->transRollback();
            throw $exception;
        }

        $this->invalidate();

        return true;
    }

    private function begin(): void
    {
        if (!$this->database->transBegin()) {
            throw new RuntimeException('The spotlight transaction could not be started.');
        }
    }

    /** @return list<array<string, mixed>> */
    private function lockedRows(): array
    {
        $table = $this->database->protectIdentifiers('sideboxes_spotlight');
        $order = $this->database->protectIdentifiers('order');
        $id = $this->database->protectIdentifiers('id');

        return $this->rows($this->database->query(
            'SELECT * FROM ' . $table
            . ' ORDER BY ' . $order . ' ASC, ' . $id . ' ASC LIMIT 101 FOR UPDATE',
        ));
    }

    /** @param list<array<string, mixed>> $rows */
    private function resequence(array $rows): void
    {
        foreach ($rows as $index => $row) {
            $id = (int) ($row['id'] ?? 0);
            $order = ($index + 1) * 10;
            if ($id <= 0) {
                throw new RuntimeException('The spotlight ordering data is invalid.');
            }
            if ((int) ($row['order'] ?? 0) === $order) {
                continue;
            }
            if (!$this->database->table('sideboxes_spotlight')
                ->where('id', $id)
                ->update(['order' => $order])) {
                throw new RuntimeException('The spotlight ordering could not be normalized.');
            }
        }
    }

    /** @return list<array<string, mixed>> */
    private function rows(BaseResult|false $result): array
    {
        if (!$result instanceof BaseResult) {
            throw new RuntimeException('The spotlight query failed.');
        }

        return $this->validRows($result->getResultArray());
    }

    /** @param array<mixed> $rows @return list<array<string, mixed>> */
    private function validRows(array $rows): array
    {
        return array_values(array_filter($rows, 'is_array'));
    }

    private function invalidate(): void
    {
        if (!$this->cacheEnabled()) {
            return;
        }

        try {
            $this->cache->delete(self::CACHE_KEY);
        } catch (Throwable $exception) {
            $this->cacheFailure('invalidate', $exception);
        }
    }

    private function cacheEnabled(): bool
    {
        return $this->cacheSeconds > 0 && $this->cacheSeconds <= 3_600;
    }

    private function cacheFailure(string $operation, Throwable $exception): void
    {
        log_message('warning', 'Spotlight cache {operation} failed: {type}', [
            'operation' => $operation,
            'type' => $exception::class,
        ]);
    }
}
