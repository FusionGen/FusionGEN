<?php

declare(strict_types=1);

namespace Modules\Tooltip\Infrastructure;

/** Named item-template flag checks used by the tooltip presenter. */
final class ItemFlags
{
    private const HEROIC_TOOLTIP = 0x00000008;
    private const UNIQUE_EQUIPPABLE = 0x00080000;
    private const BOUND_TO_ACCOUNT = 0x08000000;

    public static function isHeroic(int $flags): bool
    {
        return ($flags & self::HEROIC_TOOLTIP) !== 0;
    }

    public static function isUniqueEquippable(int $flags): bool
    {
        return ($flags & self::UNIQUE_EQUIPPABLE) !== 0;
    }

    public static function isBoundToAccount(int $flags): bool
    {
        return ($flags & self::BOUND_TO_ACCOUNT) !== 0;
    }
}
