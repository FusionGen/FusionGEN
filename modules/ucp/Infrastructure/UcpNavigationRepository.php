<?php

namespace Modules\Ucp\Infrastructure;

use CodeIgniter\Cache\CacheInterface;
use CodeIgniter\Database\BaseConnection;
use RuntimeException;

/** Reads and persists the database-backed UCP navigation. */
final class UcpNavigationRepository
{
    private const CACHE_KEY = 'ucp_navigation_rows';
    private const CACHE_TTL = 300;

    public function __construct(
        private readonly BaseConnection $database,
        private readonly CacheInterface $cache,
    ) {
    }

    /** @return list<array<string, mixed>> */
    public function all(bool $enabledOnly = false): array
    {
        $rows = $this->cache->get(self::CACHE_KEY);
        if (!is_array($rows)) {
            $rows = $this->database->table('menu_ucp')
                ->select('*')
                ->orderBy('group', 'ASC')
                ->orderBy('order', 'ASC')
                ->orderBy('id', 'ASC')
                ->get()
                ->getResultArray();
            $this->cache->save(self::CACHE_KEY, $rows, self::CACHE_TTL);
        }
        $rows = array_values(array_filter($rows, 'is_array'));
        if (!$enabledOnly) {
            return $rows;
        }

        return array_values(array_filter(
            $rows,
            static fn (array $row): bool => (int) ($row['enabled'] ?? 0) === 1,
        ));
    }

    /** @param array<string, mixed> $values */
    public function save(?int $id, array $values): int
    {
        if ($id !== null) {
            $existing = $this->find($id);
            if ($existing === null) {
                throw new RuntimeException('The UCP navigation entry does not exist.');
            }
            $oldGroup = (int) $existing['group'];
            $newGroup = (int) $values['group'];
            $this->transaction(function () use ($id, $values, $oldGroup, $newGroup): void {
                if ($oldGroup !== $newGroup) {
                    $maximum = $this->database->table('menu_ucp')
                        ->selectMax('order', 'maximum')
                        ->where('group', $newGroup)
                        ->get()
                        ->getRowArray();
                    $values['order'] = max(0, (int) ($maximum['maximum'] ?? 0)) + 1;
                }
                if (!$this->database->table('menu_ucp')->where('id', $id)->update($values)) {
                    throw new RuntimeException('The UCP navigation entry could not be updated.');
                }
                if ($oldGroup !== $newGroup) {
                    $this->normalizeOrder($oldGroup);
                    $this->normalizeOrder($newGroup);
                }
            });
            $this->invalidate();

            return $id;
        }

        $maximum = $this->database->table('menu_ucp')
            ->selectMax('order', 'maximum')
            ->where('group', (int) $values['group'])
            ->get()
            ->getRowArray();
        $values['order'] = max(0, (int) ($maximum['maximum'] ?? 0)) + 1;
        if (!$this->database->table('menu_ucp')->insert($values)) {
            throw new RuntimeException('The UCP navigation entry could not be created.');
        }
        $this->invalidate();

        return (int) $this->database->insertID();
    }

    public function delete(int $id): void
    {
        $row = $this->find($id);
        if ($row === null) {
            return;
        }

        $this->transaction(function () use ($id, $row): void {
            $this->database->table('menu_ucp')->where('id', $id)->delete();
            $this->normalizeOrder((int) $row['group']);
        });
        $this->invalidate();
    }

    public function move(int $id, string $direction): void
    {
        $this->transaction(function () use ($id, $direction): void {
            $row = $this->find($id);
            if ($row === null) {
                throw new RuntimeException('The UCP navigation entry does not exist.');
            }

            $comparison = $direction === 'up' ? '<' : '>';
            $ordering = $direction === 'up' ? 'DESC' : 'ASC';
            $target = $this->database->table('menu_ucp')
                ->select('*')
                ->where('group', (int) $row['group'])
                ->where('order ' . $comparison, (int) $row['order'])
                ->orderBy('order', $ordering)
                ->orderBy('id', $ordering)
                ->limit(1)
                ->get()
                ->getRowArray();
            if (!is_array($target)) {
                return;
            }

            $this->database->table('menu_ucp')
                ->where('id', (int) $row['id'])
                ->update(['order' => (int) $target['order']]);
            $this->database->table('menu_ucp')
                ->where('id', (int) $target['id'])
                ->update(['order' => (int) $row['order']]);
        });
        $this->invalidate();
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        $row = $this->database->table('menu_ucp')
            ->select('*')
            ->where('id', $id)
            ->get()
            ->getRowArray();

        return is_array($row) ? $row : null;
    }

    private function normalizeOrder(int $group): void
    {
        $rows = $this->database->table('menu_ucp')
            ->select('*')
            ->where('group', $group)
            ->orderBy('order', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
        foreach ($rows as $index => $row) {
            $this->database->table('menu_ucp')
                ->where('id', (int) $row['id'])
                ->update(['order' => $index + 1]);
        }
    }

    private function transaction(callable $operation): void
    {
        $this->database->transException(true)->transStart();
        $operation();
        $this->database->transComplete();
    }

    private function invalidate(): void
    {
        $this->cache->delete(self::CACHE_KEY);
    }
}
