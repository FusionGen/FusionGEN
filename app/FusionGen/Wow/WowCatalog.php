<?php

namespace FusionGen\Wow;

/**
 * Resolves global World of Warcraft catalogue identifiers for PHP and Smarty.
 * The catalogues are CI4 language files, so the active site locale is respected.
 */
final class WowCatalog
{
    /**
     * Common world maps offered as safe ACP presets. The value is the first
     * expansion in which the map exists; arbitrary private map IDs stay valid.
     *
     * @var array<int, int>
     */
    private const MAP_EXPANSIONS = [
        0 => 0,
        1 => 0,
        530 => 1,
        571 => 2,
        638 => 3,
        646 => 3,
        648 => 3,
        974 => 3,
        860 => 4,
        870 => 4,
        1116 => 5,
        1220 => 6,
        1669 => 6,
        1642 => 7,
        1643 => 7,
        1718 => 7,
        2222 => 8,
        2364 => 8,
        2374 => 8,
        2444 => 9,
        2454 => 9,
        2548 => 9,
        2552 => 10,
        2601 => 10,
        2872 => 10,
        2930 => 11,
    ];

    public function zone(int $id): string
    {
        return $this->value('WowZones.zones', $id, 'Wow.unknownZone');
    }

    public function map(int $id): string
    {
        return $this->value('WowMaps.maps', $id, 'Wow.unknownMap');
    }

    /** @return list<array{id: int, name: string, minimumExpansion: int}> */
    public function mapOptions(): array
    {
        $maps = lang('WowMaps.maps');
        $fallback = lang('Wow.unknownMap');
        $fallback = is_string($fallback) ? $fallback : 'Unknown';
        $options = [];
        foreach (self::MAP_EXPANSIONS as $id => $minimumExpansion) {
            $options[] = [
                'id' => $id,
                'name' => is_array($maps) && is_string($maps[$id] ?? null)
                    ? $maps[$id]
                    : $fallback,
                'minimumExpansion' => $minimumExpansion,
            ];
        }

        return $options;
    }

    public function race(int $id): string
    {
        return $this->value('WowConstants.races', $id, 'Wow.unknownRace');
    }

    public function characterClass(int $id): string
    {
        return $this->value('WowConstants.classes', $id, 'Wow.unknownClass');
    }

    private function value(string $catalogueKey, int $id, string $fallbackKey): string
    {
        $catalogue = lang($catalogueKey);

        if (is_array($catalogue) && isset($catalogue[$id]) && is_string($catalogue[$id])) {
            return $catalogue[$id];
        }

        $fallback = lang($fallbackKey);

        return is_string($fallback) ? $fallback : 'Unknown';
    }
}
