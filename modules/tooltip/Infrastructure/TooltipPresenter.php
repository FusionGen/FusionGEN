<?php

declare(strict_types=1);

namespace Modules\Tooltip\Infrastructure;

use FusionGen\Realms\RealmDescriptor;
use FusionGen\Realms\RealmItemTemplateReader;
use FusionGen\Wow\SpellTextReader;
use Throwable;

/** Converts a realm item-template row into escaped Smarty tooltip data. */
final class TooltipPresenter
{
    public function __construct(
        private readonly RealmItemTemplateReader $items,
        private readonly SpellTextReader $spellText,
    ) {
    }

    /** @return array<string, mixed>|null */
    public function item(RealmDescriptor $realm, int $itemId, int $transmogId = 0): ?array
    {
        $item = $this->items->item($realm, $itemId);
        if ($item === null) {
            return null;
        }

        $bind = $this->catalogue('WowTooltip.bind');
        $slots = $this->catalogue('WowTooltip.slots');
        $damages = $this->catalogue('WowTooltip.damages');
        $stats = $this->catalogue('WowTooltip.stats');
        $triggers = $this->catalogue('WowTooltip.spelltriggers');
        $rawName = $this->string($item, 'name');
        $name = preg_replace('/\\|c[0-9a-f]{8}|\\|r/i', '', $rawName) ?? $rawName;
        $flags = $this->integer($item, 'Flags');
        $maximumCount = $this->integer($item, 'maxcount');
        $requiredSpellId = $this->integer($item, 'requiredspell');
        $spellData = $this->spells($item, $triggers, $requiredSpellId);

        return [
            'name' => $name,
            'quality' => max(0, min($this->integer($item, 'Quality'), 7)),
            'heroic' => ItemFlags::isHeroic($flags),
            'accountBound' => ItemFlags::isBoundToAccount($flags),
            'bind' => $this->lookup($bind, $this->integer($item, 'bonding')),
            'uniqueEquipped' => ItemFlags::isUniqueEquippable($flags),
            'uniqueCount' => $maximumCount > 0 ? $maximumCount : null,
            'slot' => $this->lookup($slots, $this->integer($item, 'InventoryType')),
            'type' => $this->type($item),
            'durability' => $this->integer($item, 'MaxDurability'),
            'armor' => $this->nullableNumber($item, 'armor'),
            'required' => $this->integer($item, 'RequiredLevel'),
            'allowedClasses' => $this->allowedClasses($item, $realm),
            'allowedRaces' => $this->allowedRaces($item, $realm),
            'level' => $this->integer($item, 'ItemLevel'),
            'stackSize' => max(1, $this->integer($item, 'stackable')),
            'damages' => $this->damages($item, $damages),
            'speed' => $this->speed($item),
            'dps' => $this->dps($item),
            'resistances' => $this->resistances($item),
            'sockets' => $this->sockets($item),
            'socketBonus' => $this->positiveInteger($item, 'socketBonus'),
            'attributes' => $this->attributes($item, $stats),
            'spells' => $spellData['effects'],
            'requiredSpell' => $spellData['required'],
            'containerSlots' => $this->positiveInteger($item, 'ContainerSlots'),
            'duration' => $this->positiveInteger($item, 'duration'),
            'description' => $this->string($item, 'description'),
            'remoteDescription' => $this->string($item, 'htmlTooltip'),
            'wowheadBaseUrl' => $realm->itemDataEdition() === \FusionGen\Wow\ItemDataEdition::FOREVER
                ? 'https://www.wowhead.com/forever'
                : $this->wowheadBaseUrl($realm->expansion),
            'transmog' => $this->transmog($realm, $itemId, $transmogId),
        ];
    }

    private function wowheadBaseUrl(int $expansion): string
    {
        return match ($expansion) {
            0 => 'https://www.wowhead.com/classic',
            1 => 'https://www.wowhead.com/tbc',
            2 => 'https://www.wowhead.com/wotlk',
            3 => 'https://www.wowhead.com/cata',
            4 => 'https://www.wowhead.com/mop-classic',
            default => 'https://www.wowhead.com',
        };
    }

    /** @param array<string, mixed> $item
     *  @param array<int, string> $types
     *  @return list<array{minimum: float|int, maximum: float|int, type: string|null}>
     */
    private function damages(array $item, array $types): array
    {
        $damages = [];
        for ($index = 1; $index <= 5; $index++) {
            $minimum = $this->nullableNumber($item, 'dmg_min' . $index);
            $maximum = $this->nullableNumber($item, 'dmg_max' . $index);
            if ($minimum === null || $maximum === null || ($minimum == 0 && $maximum == 0)) {
                continue;
            }
            $damages[] = [
                'minimum' => $minimum,
                'maximum' => $maximum,
                'type' => $this->lookup($types, $this->integer($item, 'dmg_type' . $index)),
            ];
        }

        return $damages;
    }

    /** @param array<string, mixed> $item */
    private function speed(array $item): ?string
    {
        $delay = $this->integer($item, 'delay');

        return $delay > 0 ? number_format($delay / 1000, 2, '.', '') : null;
    }

    /** @param array<string, mixed> $item */
    private function dps(array $item): ?float
    {
        $delay = $this->integer($item, 'delay');
        if ($delay <= 0) {
            return null;
        }

        $averageDamage = 0.0;
        for ($index = 1; $index <= 5; $index++) {
            $minimum = $this->nullableNumber($item, 'dmg_min' . $index);
            $maximum = $this->nullableNumber($item, 'dmg_max' . $index);
            if ($minimum !== null && $maximum !== null) {
                $averageDamage += ($minimum + $maximum) / 2;
            }
        }

        return $averageDamage > 0 ? round($averageDamage / ($delay / 1000), 1) : null;
    }

    /** @return array<int, string> */
    private function catalogue(string $key): array
    {
        $values = lang($key);

        return is_array($values) ? $values : [];
    }

    /** @param array<int, string|null> $catalogue */
    private function lookup(array $catalogue, int $id): ?string
    {
        return isset($catalogue[$id]) && is_string($catalogue[$id]) ? $catalogue[$id] : null;
    }

    /** @param array<string, mixed> $item */
    private function type(array $item): ?string
    {
        $key = match ($this->integer($item, 'class')) {
            2 => 'WowTooltip.weapon_sub',
            4 => 'WowTooltip.armor_sub',
            default => null,
        };

        return $key === null ? null : $this->lookup($this->catalogue($key), $this->integer($item, 'subclass'));
    }

    /** @param array<string, mixed> $item
     * @return list<array{value: float|int, label: string}>
     */
    private function resistances(array $item): array
    {
        $resistances = [];
        $fields = [
            'holy' => 'holy_res',
            'nature' => 'nature_res',
            'fire' => 'fire_res',
            'frost' => 'frost_res',
            'shadow' => 'shadow_res',
            'arcane' => 'arcane_res',
        ];
        foreach ($fields as $key => $field) {
            $value = $this->nullableNumber($item, $field) ?? $this->attribute($item, match ($key) {
                'holy' => 53, 'nature' => 55, 'fire' => 51, 'frost' => 52, 'shadow' => 54, 'arcane' => 56
            });
            if ($value !== null && $value != 0) {
                $resistances[] = ['value' => $value, 'label' => (string) lang('Tooltip.' . $key)];
            }
        }

        return $resistances;
    }

    /** @param array<string, mixed> $item
     * @return list<array{class: string, label: string}>
     */
    private function sockets(array $item): array
    {
        $sockets = [];
        for ($index = 1; $index <= 3; $index++) {
            $color = $this->integer($item, 'socketColor_' . $index);
            $name = SocketTypes::name($color);
            if ($name !== null) {
                $sockets[] = [
                    'class' => 'socket-' . str_replace('_', '-', $name) . ' q0',
                    'color' => $color,
                    'label' => (string) lang('Tooltip.' . $name),
                ];
            }
        }

        return $sockets;
    }

    /** @param array<string, mixed> $item
     * @param array<int, string> $stats
     * @return list<array{kind: string, value: float|int, label: string}>
     */
    private function attributes(array $item, array $stats): array
    {
        $attributes = [];
        for ($index = 1; $index <= 10; $index++) {
            $value = $this->nullableNumber($item, 'stat_value' . $index);
            $type = $this->integer($item, 'stat_type' . $index);
            $label = $this->lookup($stats, $type);
            if ($value === null || $value == 0 || $label === null) {
                continue;
            }
            $kind = in_array($type, [42, 46], true) ? 'restores' : ($type > 7 ? 'increases' : 'regular');
            $attributes[] = ['kind' => $kind, 'value' => $value, 'label' => $label];
        }

        return $attributes;
    }

    /** @param array<string, mixed> $item
     * @param array<int, string> $triggers
     * @return array{
     *     effects: list<array{id: int, trigger: string, text: string|null}>,
     *     required: array{id: int, text: string|null}|null
     * }
     */
    private function spells(array $item, array $triggers, int $requiredSpellId): array
    {
        $spells = [];
        $spellIds = [];
        for ($index = 1; $index <= 5; $index++) {
            $id = $this->integer($item, 'spellid_' . $index);
            if ($id > 0) {
                $spellIds[] = $id;
                $spells[] = [
                    'id' => $id,
                    'trigger' => $this->lookup($triggers, $this->integer($item, 'spelltrigger_' . $index)) ?? '',
                    'text' => null,
                ];
            }
        }

        if ($requiredSpellId > 0) {
            $spellIds[] = $requiredSpellId;
        }
        $texts = $this->spellText->texts($spellIds);
        foreach ($spells as &$spell) {
            $spell['text'] = $texts[$spell['id']] ?? null;
        }
        unset($spell);

        return [
            'effects' => $spells,
            'required' => $requiredSpellId > 0
                ? ['id' => $requiredSpellId, 'text' => $texts[$requiredSpellId] ?? null]
                : null,
        ];
    }

    /** @param array<string, mixed> $item
     *  @return list<array{id: int, name: string}>
     */
    private function allowedClasses(array $item, RealmDescriptor $realm): array
    {
        $mask = $this->integer($item, 'AllowableClass');
        if ($mask <= 0) {
            return [];
        }

        $classes = $this->catalogue('WowConstants.classes');
        $allowed = [];
        foreach ($realm->availableClassIds() as $classId) {
            $name = $this->lookup($classes, $classId);
            if (($mask & (1 << ($classId - 1))) !== 0 && $name !== null) {
                $allowed[] = ['id' => $classId, 'name' => $name];
            }
        }

        return count($allowed) === count($realm->availableClassIds())
            ? []
            : $allowed;
    }

    /** @param array<string, mixed> $item
     *  @return list<array{id: int, name: string}>
     */
    private function allowedRaces(array $item, RealmDescriptor $realm): array
    {
        $mask = $this->integer($item, 'AllowableRace');
        if ($mask <= 0) {
            return [];
        }

        $races = $this->catalogue('WowConstants.races');
        $allowed = [];
        foreach ($realm->availableRaceIds() as $raceId) {
            if ($raceId >= PHP_INT_SIZE * 8) {
                continue;
            }

            $name = $this->lookup($races, $raceId);
            if (($mask & (1 << ($raceId - 1))) !== 0 && $name !== null) {
                $allowed[] = ['id' => $raceId, 'name' => $name];
            }
        }

        return count($allowed) === count($realm->availableRaceIds())
            ? []
            : $allowed;
    }

    /** @return array{id: int, name: string, quality: int}|null */
    private function transmog(
        RealmDescriptor $realm,
        int $itemId,
        int $transmogId,
    ): ?array {
        if ($transmogId <= 0 || $transmogId === $itemId) {
            return null;
        }

        try {
            $transmog = $this->items->item($realm, $transmogId);
        } catch (Throwable) {
            return null;
        }
        if ($transmog === null) {
            return null;
        }

        $name = $this->string($transmog, 'name');
        $name = preg_replace('/\\|c[0-9a-f]{8}|\\|r/i', '', $name) ?? $name;
        if ($name === '') {
            return null;
        }

        return [
            'id' => $transmogId,
            'name' => $name,
            'quality' => max(0, min($this->integer($transmog, 'Quality'), 7)),
        ];
    }

    /** @param array<string, mixed> $item */
    private function attribute(array $item, int $wanted): float|int|null
    {
        for ($index = 1; $index <= 10; $index++) {
            if ($this->integer($item, 'stat_type' . $index) === $wanted) {
                return $this->nullableNumber($item, 'stat_value' . $index);
            }
        }

        return null;
    }

    /** @param array<string, mixed> $item */
    private function integer(array $item, string $key): int
    {
        return is_numeric($item[$key] ?? null) ? (int) $item[$key] : 0;
    }

    /** @param array<string, mixed> $item */
    private function positiveInteger(array $item, string $key): ?int
    {
        $value = $this->integer($item, $key);

        return $value > 0 ? $value : null;
    }

    /** @param array<string, mixed> $item */
    private function nullableNumber(array $item, string $key): float|int|null
    {
        if (!is_numeric($item[$key] ?? null)) {
            return null;
        }

        return str_contains((string) $item[$key], '.') ? (float) $item[$key] : (int) $item[$key];
    }

    /** @param array<string, mixed> $item */
    private function string(array $item, string $key): string
    {
        return is_string($item[$key] ?? null) ? $item[$key] : '';
    }
}
