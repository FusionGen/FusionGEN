<?php

declare(strict_types=1);

namespace Modules\Tooltip\Infrastructure;

/** Exact socket-color identifiers supported by item metadata. */
final class SocketTypes
{
    /** @var array<int, string> */
    private const NAMES = [
        1 => 'meta',
        2 => 'red',
        4 => 'yellow',
        8 => 'blue',
        14 => 'prismatic',
        16 => 'hydraulic',
        32 => 'cogwheel',
        64 => 'relic_iron',
        128 => 'relic_blood',
        256 => 'relic_shadow',
        512 => 'relic_fel',
        1024 => 'relic_arcane',
        2048 => 'relic_frost',
        4096 => 'relic_fire',
        8192 => 'relic_water',
        16384 => 'relic_life',
        32768 => 'relic_storm',
        65536 => 'relic_holy',
        131072 => 'red_punchcard',
        262144 => 'yellow_punchcard',
        524288 => 'blue_punchcard',
        1048576 => 'domination',
        4194304 => 'tinker',
        8388608 => 'primordial',
    ];

    public static function name(int $color): ?string
    {
        return self::NAMES[$color] ?? null;
    }
}
