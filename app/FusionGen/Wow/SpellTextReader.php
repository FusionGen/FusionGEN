<?php

namespace FusionGen\Wow;

use CodeIgniter\Cache\CacheInterface;
use CodeIgniter\Database\BaseConnection;
use Throwable;

/** Reads the CMS-owned, English spell-text catalogue used by item tooltips. */
final class SpellTextReader
{
    private const CACHE_TTL = 31_536_000;
    private const MISSING_CACHE_TTL = 86_400;
    private const MISSING = '__missing__';

    /** @var array<int, string|null> */
    private array $memory = [];

    public function __construct(private readonly BaseConnection $cms, private readonly CacheInterface $cache)
    {
    }

    public function text(int $spellId): ?string
    {
        return $this->texts([$spellId])[$spellId] ?? null;
    }

    /** @param list<int> $spellIds @return array<int, string|null> */
    public function texts(array $spellIds): array
    {
        $spellIds = array_slice(array_values(array_unique(array_filter(
            array_map('intval', $spellIds),
            static fn (int $spellId): bool => $spellId > 0,
        ))), 0, 100);
        if ($spellIds === []) {
            return [];
        }

        $texts = [];
        $missing = [];
        foreach ($spellIds as $spellId) {
            if (array_key_exists($spellId, $this->memory)) {
                $texts[$spellId] = $this->memory[$spellId];
                continue;
            }

            $cached = $this->cache->get($this->key($spellId));
            if (is_string($cached)) {
                $texts[$spellId] = $cached === self::MISSING ? null : $cached;
                $this->memory[$spellId] = $texts[$spellId];
                continue;
            }
            $missing[] = $spellId;
        }

        if ($missing !== []) {
            $rows = $this->databaseTexts($missing);
            if ($rows === null) {
                foreach ($missing as $spellId) {
                    $texts[$spellId] = null;
                    $this->memory[$spellId] = null;
                }

                return $texts;
            }

            foreach ($rows as $row) {
                $spellId = (int) ($row['spellId'] ?? 0);
                if ($spellId > 0 && is_string($row['spellText'] ?? null)) {
                    $texts[$spellId] = $row['spellText'];
                }
            }
            foreach ($missing as $spellId) {
                $text = $texts[$spellId] ?? null;
                $texts[$spellId] = $text;
                $this->memory[$spellId] = $text;
                $this->cache->save(
                    $this->key($spellId),
                    $text ?? self::MISSING,
                    $text === null ? self::MISSING_CACHE_TTL : self::CACHE_TTL,
                );
            }
        }

        return $texts;
    }

    /** @param list<int> $spellIds
     *  @return list<array<string, mixed>>|null
     */
    private function databaseTexts(array $spellIds): ?array
    {
        try {
            $result = $this->cms->table('spelltext_en')
                ->select('*')
                ->whereIn('spellId', $spellIds)
                ->get();
            if ($result === false) {
                log_message('warning', 'Spell-text lookup failed without blocking the item tooltip.');

                return null;
            }

            return $result->getResultArray();
        } catch (Throwable $exception) {
            log_message('warning', 'Spell-text lookup failed without blocking the item tooltip: {type}', [
                'type' => $exception::class,
            ]);

            return null;
        }
    }

    private function key(int $spellId): string
    {
        return 'spell_text_v2_' . $spellId;
    }
}
