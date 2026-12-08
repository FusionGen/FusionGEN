<?php

namespace FusionGen\Wow;

use CodeIgniter\Database\BaseConnection;
use RuntimeException;
use Throwable;

/** Reads and writes shared item data in the CMS database. */
final class CmsItemTemplateRepository
{
    private const FALLBACK_ICON = 'inv_misc_questionmark';

    private ?bool $itemTableAvailable = null;
    private ?bool $iconTableAvailable = null;

    /** @var array<string, array<string, mixed>|null> */
    private array $items = [];

    /** @var array<string, string|null> */
    private array $icons = [];

    public function __construct(private readonly BaseConnection $cms)
    {
    }

    /** @return array<string, mixed>|null */
    public function find(int $itemId, int $expansion = 255): ?array
    {
        if (
            $itemId <= 0
            || $itemId > 4_294_967_295
            || $expansion < 0
            || $expansion > 255
            || !$this->hasItemTable()
        ) {
            return null;
        }
        $key = $itemId . '_' . $expansion;
        if (array_key_exists($key, $this->items)) {
            return $this->items[$key];
        }

        $row = $this->cms->table('item_template')
            ->where('entry', $itemId)
            ->where('expansion', $expansion)
            ->limit(1)
            ->get()
            ->getRowArray();

        return $this->items[$key] = is_array($row) ? $row : null;
    }

    public function icon(int $itemId, int $expansion = 255): ?string
    {
        if ($itemId <= 0 || $itemId > 4_294_967_295 || $expansion < 0 || $expansion > 255) {
            return null;
        }
        $key = $itemId . '_' . $expansion;
        if (array_key_exists($key, $this->icons)) {
            return $this->icons[$key];
        }

        try {
            if ($this->hasItemTable()) {
                $item = $this->cms->table('item_template')
                    ->select('icon')
                    ->where('entry', $itemId)
                    ->where('expansion', $expansion)
                    ->limit(1)
                    ->get()
                    ->getRowArray();
                $icon = is_array($item) ? $this->validIcon($item['icon'] ?? null) : null;
                if ($icon !== null) {
                    return $this->icons[$key] = $icon;
                }
            }

            if ($expansion === 255 && $this->hasIconTable()) {
                $stored = $this->cms->table('item_icons')
                    ->select('icon')
                    ->where('item_id', $itemId)
                    ->limit(1)
                    ->get()
                    ->getRowArray();
                $icon = is_array($stored) ? $this->validIcon($stored['icon'] ?? null) : null;
                if ($icon !== null) {
                    return $this->icons[$key] = $icon;
                }
            }
        } catch (Throwable) {
            return $this->icons[$key] = null;
        }

        return $this->icons[$key] = null;
    }

    /** @param array<string, mixed> $item */
    public function save(array $item, int $expansion = 255): void
    {
        if (!$this->hasItemTable()) {
            throw new RuntimeException('The CMS item cache table is unavailable.');
        }

        $entry = $this->integer($item, 'entry', 1, 4_294_967_295);
        $name = $this->text($item, 'name', 255);
        $icon = $this->validIcon($item['icon'] ?? null);
        if (
            $entry === null
            || $name === ''
            || $icon === null
            || $expansion < 0
            || $expansion > 255
        ) {
            throw new RuntimeException('Remote item data is invalid.');
        }

        $record = [
            'entry' => $entry,
            'expansion' => $expansion,
            'name' => $name,
            'displayid' => $this->integer($item, 'displayid', 0, 4_294_967_295) ?? 0,
            'icon' => $icon,
            'Quality' => $this->integer($item, 'Quality', 0, 10) ?? 0,
            'class' => $this->integer($item, 'class', 0, 255) ?? 0,
            'subclass' => $this->integer($item, 'subclass', 0, 255) ?? 0,
            'ItemLevel' => $this->integer($item, 'ItemLevel', 0, 65_535) ?? 0,
            'InventoryType' => $this->integer($item, 'InventoryType', 0, 255) ?? 0,
            'stackable' => $this->integer($item, 'stackable', 1, 4_294_967_295) ?? 1,
            'htmlTooltip' => $this->text($item, 'htmlTooltip', 1_000_000),
        ];
        if (!$this->cms->table('item_template')->replace($record)) {
            throw new RuntimeException('Remote item data could not be persisted.');
        }
        $this->items[$entry . '_' . $expansion] = $record;
        $this->icons[$entry . '_' . $expansion] = $icon;
    }

    private function validIcon(mixed $value): ?string
    {
        if (!is_string($value) || preg_match('/^[A-Za-z0-9_-]{1,255}$/', $value) !== 1) {
            return null;
        }

        return strtolower($value) === self::FALLBACK_ICON ? self::FALLBACK_ICON : $value;
    }

    private function hasItemTable(): bool
    {
        return $this->itemTableAvailable ??= $this->cms->tableExists('item_template');
    }

    private function hasIconTable(): bool
    {
        return $this->iconTableAvailable ??= $this->cms->tableExists('item_icons');
    }

    /** @param array<string, mixed> $item */
    private function integer(array $item, string $key, int $minimum, int $maximum): ?int
    {
        $value = $item[$key] ?? null;
        if (!is_int($value) && !(is_string($value) && ctype_digit($value))) {
            return null;
        }
        $value = (int) $value;

        return $value >= $minimum && $value <= $maximum ? $value : null;
    }

    /** @param array<string, mixed> $item */
    private function text(array $item, string $key, int $maximum): string
    {
        $value = is_string($item[$key] ?? null) ? trim($item[$key]) : '';

        return mb_substr($value, 0, $maximum, 'UTF-8');
    }
}
