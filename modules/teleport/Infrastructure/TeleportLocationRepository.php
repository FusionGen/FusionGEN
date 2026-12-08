<?php

declare(strict_types=1);

namespace Modules\Teleport\Infrastructure;

use CodeIgniter\Cache\CacheInterface;
use CodeIgniter\Database\BaseConnection;
use FusionGen\Localization\JsonTranslations;
use RuntimeException;

final class TeleportLocationRepository
{
    private const CACHE_KEY = 'teleport_location_rows_v2';
    private const CACHE_TTL = 300;

    public function __construct(
        private readonly BaseConnection $cms,
        private readonly CacheInterface $cache,
    ) {
    }

    /** @return list<array<string, mixed>> */
    public function all(?string $locale = null): array
    {
        $rows = $this->rows();
        if ($locale === null) {
            return $rows;
        }

        foreach ($rows as &$row) {
            $row['name'] = JsonTranslations::value((string) ($row['name'] ?? ''), $locale);
            $row['description'] = JsonTranslations::value((string) ($row['description'] ?? ''), $locale);
            $row['section'] = JsonTranslations::value((string) ($row['section'] ?? ''), $locale);
        }
        unset($row);
        usort($rows, static fn (array $first, array $second): int => [
            (int) ($first['realm'] ?? 0),
            mb_strtolower((string) ($first['section'] ?? '')),
            mb_strtolower((string) ($first['name'] ?? '')),
        ] <=> [
            (int) ($second['realm'] ?? 0),
            mb_strtolower((string) ($second['section'] ?? '')),
            mb_strtolower((string) ($second['name'] ?? '')),
        ]);

        return $rows;
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        foreach ($this->rows() as $row) {
            if ((int) ($row['id'] ?? 0) === $id) {
                return $row;
            }
        }

        return null;
    }

    /** @param array<string, int|float|string> $data */
    public function create(array $data): int
    {
        if (!$this->cms->table('teleport_locations')->insert($data)) {
            throw new RuntimeException('The teleport location could not be created.');
        }
        $id = (int) $this->cms->insertID();
        if ($id <= 0) {
            throw new RuntimeException('The teleport location ID is invalid.');
        }
        $this->cache->delete(self::CACHE_KEY);

        return $id;
    }

    /** @param array<string, int|float|string> $data */
    public function update(int $id, array $data): void
    {
        if ($id <= 0) {
            throw new RuntimeException('The teleport location could not be updated.');
        }
        $updated = $this->cms->table('teleport_locations')
            ->where('id', $id)
            ->update($data);
        if (!$updated) {
            throw new RuntimeException('The teleport location could not be updated.');
        }
        $this->cache->delete(self::CACHE_KEY);
    }

    public function delete(int $id): void
    {
        if ($id <= 0) {
            throw new RuntimeException('The teleport location could not be deleted.');
        }
        $deleted = $this->cms->table('teleport_locations')
            ->where('id', $id)
            ->delete();
        if (!$deleted) {
            throw new RuntimeException('The teleport location could not be deleted.');
        }
        $this->cache->delete(self::CACHE_KEY);
    }

    /** @return array{vp: int, dp: int} */
    public function points(int $accountId): array
    {
        $row = $this->cms->table('account_data')
            ->select('vp, dp')
            ->where('id', $accountId)
            ->limit(1)
            ->get()
            ->getRowArray();

        return [
            'vp' => max(0, (int) ($row['vp'] ?? 0)),
            'dp' => max(0, (int) ($row['dp'] ?? 0)),
        ];
    }

    /** @return list<array<string, mixed>> */
    private function rows(): array
    {
        $cached = $this->cache->get(self::CACHE_KEY);
        if (is_array($cached)) {
            return array_values(array_filter($cached, 'is_array'));
        }

        $rows = $this->cms->table('teleport_locations AS location')
            ->select('location.*, realms.realmName')
            ->join('realms', 'realms.id = location.realm')
            ->orderBy('location.realm', 'ASC')
            ->get()
            ->getResultArray();
        $this->cache->save(self::CACHE_KEY, $rows, self::CACHE_TTL);

        return $rows;
    }
}
