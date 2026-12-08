<?php

namespace FusionGen\Sideboxes;

use CodeIgniter\Cache\CacheInterface;
use CodeIgniter\Database\BaseConnection;
use FusionGen\Localization\JsonTranslations;

/** Reads the operator-managed placement/order records without loading CI3 sideboxes. */
final class SideboxRepository
{
    private const CACHE_KEY = 'sidebox_placement_rows';
    private const CACHE_TTL = 300;

    public function __construct(
        private readonly BaseConnection $database,
        private readonly CacheInterface $cache,
    ) {
    }

    /** @return list<SideboxInstance> */
    public function all(string $locale): array
    {
        $sideboxes = [];
        $rows = $this->rows();
        foreach ($rows as $row) {
            $type = is_string($row['type'] ?? null) ? $row['type'] : '';
            $id = (int) ($row['id'] ?? 0);
            if ($id <= 0 || preg_match('/^[a-z][a-z0-9_]{0,48}$/', $type) !== 1) {
                log_message('error', 'Ignoring invalid sidebox placement {id}.', ['id' => $id]);
                continue;
            }
            $permission = is_string($row['permission'] ?? null)
                && trim($row['permission']) !== ''
                    ? trim($row['permission'])
                    : null;
            $sideboxes[] = new SideboxInstance(
                $id,
                $type,
                $this->title($row['displayName'] ?? '', $locale, $type),
                $permission,
            );
        }

        return $sideboxes;
    }

    /** @return list<array<string, mixed>> */
    private function rows(): array
    {
        $cached = $this->cache->get(self::CACHE_KEY);
        if (is_array($cached)) {
            return array_values(array_filter($cached, 'is_array'));
        }

        $rows = $this->database->table('sideboxes')
            ->select('id, type, displayName, permission')
            ->orderBy('order', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
        $this->cache->save(self::CACHE_KEY, $rows, self::CACHE_TTL);

        return $rows;
    }

    private function title(mixed $value, string $locale, string $fallback): string
    {
        if (!is_string($value) || trim($value) === '') {
            return $fallback;
        }
        $title = JsonTranslations::value($value, $locale);

        return $title !== '' ? $title : $fallback;
    }
}
