<?php

namespace Modules\SideboxCustom\Infrastructure;

use CodeIgniter\Cache\CacheInterface;
use CodeIgniter\Database\BaseConnection;
use FusionGen\Localization\JsonTranslations;

/** Reads the established multilingual custom-sidebox content row. */
final class CustomContentReader
{
    private const CACHE_KEY = 'sidebox_custom_content_rows_v1';
    private const CACHE_TTL = 300;

    public function __construct(
        private readonly BaseConnection $database,
        private readonly CacheInterface $cache,
    ) {
    }

    public function content(int $sideboxId, string $locale): string
    {
        if ($sideboxId <= 0) {
            return '';
        }

        $content = $this->rows()[$sideboxId] ?? '';

        return JsonTranslations::value($content, $locale);
    }

    /** @return array<int, string> */
    private function rows(): array
    {
        $cached = $this->cache->get(self::CACHE_KEY);
        if (is_array($cached)) {
            return array_filter(
                $cached,
                static fn (mixed $content, mixed $id): bool => is_int($id)
                    && $id > 0
                    && is_string($content),
                ARRAY_FILTER_USE_BOTH,
            );
        }

        $content = [];
        $rows = $this->database->table('sideboxes_custom')
            ->select('*')
            ->get()
            ->getResultArray();
        foreach ($rows as $row) {
            $sideboxId = (int) ($row['sidebox_id'] ?? 0);
            if ($sideboxId > 0 && is_string($row['content'] ?? null)) {
                $content[$sideboxId] = $row['content'];
            }
        }
        $this->cache->save(self::CACHE_KEY, $content, self::CACHE_TTL);

        return $content;
    }
}
