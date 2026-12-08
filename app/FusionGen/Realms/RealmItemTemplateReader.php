<?php

namespace FusionGen\Realms;

use CodeIgniter\Cache\CacheInterface;
use FusionGen\Emulators\EmulatorRegistry;
use FusionGen\Wow\CmsItemTemplateRepository;
use FusionGen\Wow\ItemDataEdition;
use FusionGen\Wow\WowheadItemDataClient;
use RuntimeException;
use Throwable;

/** Reads item-template records using the established emulator-specific schema. */
final class RealmItemTemplateReader
{
    private const FOUND_TTL = 31_536_000;
    private const LEGACY_MISSING_TTL = 86_400;
    private const MODERN_MISSING_TTL = 300;
    private const MISSING = '__missing__';

    /** @var array<string, array<string, mixed>|null> */
    private array $memory = [];

    public function __construct(
        private readonly RealmWorldDatabase $world,
        private readonly CacheInterface $cache,
        private readonly CmsItemTemplateRepository $cmsItems,
        private readonly WowheadItemDataClient $remoteItems,
    ) {
    }

    /** @return array<string, mixed>|null */
    public function item(RealmDescriptor $realm, int $id): ?array
    {
        if ($id <= 0 || $id > 4_294_967_295) {
            return null;
        }

        $key = $this->key($realm, $id);
        if (array_key_exists($key, $this->memory)) {
            return $this->memory[$key];
        }

        $cached = $this->cache->get($key);
        if (is_array($cached)) {
            return $this->memory[$key] = $cached;
        }
        if ($cached === self::MISSING) {
            return $this->memory[$key] = null;
        }

        try {
            $row = ($realm->expansion > 4 || $realm->itemDataEdition() === ItemDataEdition::FOREVER)
                ? $this->modernItem($realm, $id)
                : $this->worldItem($realm, $id);
        } catch (Throwable $exception) {
            throw new RuntimeException(
                'Item template data is unavailable.',
                0,
                $exception,
            );
        }

        $this->cache->save(
            $key,
            is_array($row) ? $row : self::MISSING,
            is_array($row)
                ? self::FOUND_TTL
                : ($realm->expansion > 4 || $realm->itemDataEdition() === ItemDataEdition::FOREVER
                    ? self::MODERN_MISSING_TTL : self::LEGACY_MISSING_TTL),
        );

        return $this->memory[$key] = is_array($row) ? $row : null;
    }

    /** @return array<string, mixed>|null */
    private function modernItem(RealmDescriptor $realm, int $id): ?array
    {
        $edition = $realm->itemDataEdition();
        $stored = $this->cmsItems->find($id, $edition);
        if ($stored !== null) {
            return $stored;
        }

        $remote = $this->remoteItems->fetch($id, $edition);
        if ($remote === null) {
            return null;
        }

        try {
            $this->cmsItems->save($remote, $edition);
        } catch (Throwable) {
            log_message('warning', 'Remote item {item} could not be persisted in the CMS cache.', [
                'item' => $id,
            ]);
        }

        return $remote;
    }

    /** @return array<string, mixed>|null */
    private function worldItem(RealmDescriptor $realm, int $id): ?array
    {
        $definition = EmulatorRegistry::for($realm->emulator);
        if (!$definition->hasTable('item_template') || !$definition->hasColumn('item_template', 'entry')) {
            throw new RuntimeException(
                'The selected emulator does not expose item-template data.',
            );
        }

        $result = $this->world->connection($realm)
            ->table($definition->table('item_template'))
            ->select('*')
            ->where($definition->column('item_template', 'entry'), $id)
            ->limit(1)
            ->get();
        if ($result === false) {
            throw new RuntimeException(
                'The selected emulator rejected the item-template query.',
            );
        }

        $row = $result->getRowArray();

        return is_array($row) ? $this->normalize($row, $definition->columnMappings('item_template')) : null;
    }

    /**
     * Preserve every core-owned column while adding the canonical names consumed
     * by the tooltip. Matching ignores case and underscores, so VMaNGOS snake-case
     * fields and Mangos/Trinity mixed-case fields remain independent schemas.
     *
     * @param array<string, mixed> $row
     * @param array<string, string> $mappedColumns
     * @return array<string, mixed>
     */
    private function normalize(array $row, array $mappedColumns): array
    {
        $lookup = [];
        foreach ($row as $column => $value) {
            $lookup[$this->normalizedColumn($column)] = $value;
        }

        foreach ($mappedColumns as $canonical => $physical) {
            $key = $this->normalizedColumn($physical);
            if (!array_key_exists($canonical, $row) && array_key_exists($key, $lookup)) {
                $row[$canonical] = $lookup[$key];
            }
        }

        $optionalColumns = [
            'Flags',
            'bonding',
            'MaxDurability',
            'armor',
            'delay',
            'stackable',
            'socketBonus',
            'AllowableClass',
            'AllowableRace',
            'maxcount',
            'ContainerSlots',
            'RequiredSkill',
            'RequiredSkillRank',
            'requiredspell',
            'duration',
            'description',
        ];
        for ($index = 1; $index <= 10; $index++) {
            $optionalColumns[] = 'stat_type' . $index;
            $optionalColumns[] = 'stat_value' . $index;
        }
        for ($index = 1; $index <= 5; $index++) {
            $optionalColumns[] = 'spellid_' . $index;
            $optionalColumns[] = 'spelltrigger_' . $index;
        }
        for ($index = 1; $index <= 3; $index++) {
            $optionalColumns[] = 'socketColor_' . $index;
        }
        for ($index = 1; $index <= 5; $index++) {
            $optionalColumns[] = 'dmg_min' . $index;
            $optionalColumns[] = 'dmg_max' . $index;
            $optionalColumns[] = 'dmg_type' . $index;
        }
        foreach (['holy_res', 'fire_res', 'nature_res', 'frost_res', 'shadow_res', 'arcane_res'] as $column) {
            $optionalColumns[] = $column;
        }

        foreach ($optionalColumns as $canonical) {
            $key = $this->normalizedColumn($canonical);
            if (!array_key_exists($canonical, $row) && array_key_exists($key, $lookup)) {
                $row[$canonical] = $lookup[$key];
            }
        }

        return $row;
    }

    private function normalizedColumn(string $column): string
    {
        return strtolower(str_replace('_', '', $column));
    }

    private function key(RealmDescriptor $realm, int $itemId): string
    {
        return 'items_item_v4_'
            . $realm->cacheIdentity()
            . '_'
            . $itemId;
    }
}
