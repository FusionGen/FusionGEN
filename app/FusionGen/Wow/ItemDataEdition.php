<?php

declare(strict_types=1);

namespace FusionGen\Wow;

/** Non-expansion partitions in the existing unsigned-byte item reference cache. */
final class ItemDataEdition
{
    public const FOREVER = 254;

    public static function supported(int $edition): bool
    {
        return ($edition >= 0 && $edition <= 11) || $edition === self::FOREVER;
    }
}
