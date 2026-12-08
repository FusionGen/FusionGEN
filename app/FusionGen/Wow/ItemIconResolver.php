<?php

namespace FusionGen\Wow;

use CodeIgniter\Cache\CacheInterface;
use Throwable;

/** Resolves CMS item icons and shares the validated item-data API fallback. */
final class ItemIconResolver
{
    private const FALLBACK_ICON = 'inv_misc_questionmark';
    private const MISSING = '__missing__';
    private const MISSING_TTL = 300;

    /** @var array<string, string> */
    private array $memory = [];

    public function __construct(
        private readonly CmsItemTemplateRepository $items,
        private readonly CacheInterface $cache,
        private readonly WowheadItemDataClient $remoteItems,
    ) {
    }

    public function icon(int $itemId, int $expansion = 255): string
    {
        if (
            $itemId <= 0
            || $itemId > 4_294_967_295
            || (!ItemDataEdition::supported($expansion) && $expansion !== 255)
        ) {
            return self::FALLBACK_ICON;
        }
        $identity = $expansion . '_' . $itemId;
        if (isset($this->memory[$identity])) {
            return $this->memory[$identity];
        }

        $key = 'items_display_iconname_v2_' . $identity;
        $cached = $this->cache->get($key);
        if (is_string($cached) && $this->valid($cached)) {
            return $this->memory[$identity] = $cached;
        }
        if ($cached === self::MISSING) {
            return $this->memory[$identity] = self::FALLBACK_ICON;
        }

        $stored = $this->items->icon($itemId, $expansion);
        if ($stored !== null) {
            $this->cache->save($key, $stored, 31536000);

            return $this->memory[$identity] = $stored;
        }

        $remote = $this->remoteItems->fetch(
            $itemId,
            $expansion === 255 ? null : $expansion,
        );
        $icon = is_array($remote) && is_string($remote['icon'] ?? null) ? $remote['icon'] : null;
        if ($icon !== null && $this->valid($icon)) {
            try {
                $this->items->save($remote, $expansion);
            } catch (Throwable) {
                log_message('warning', 'Remote item icon {item} could not be persisted.', [
                    'item' => $itemId,
                ]);
            }
            $this->cache->save($key, $icon, 31536000);

            return $this->memory[$identity] = $icon;
        }

        $this->cache->save($key, self::MISSING, self::MISSING_TTL);

        return $this->memory[$identity] = self::FALLBACK_ICON;
    }

    private function valid(string $icon): bool
    {
        return preg_match('/^[A-Za-z0-9_-]+$/', $icon) === 1;
    }
}
