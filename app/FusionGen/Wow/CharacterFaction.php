<?php

declare(strict_types=1);

namespace FusionGen\Wow;

/** Shared World of Warcraft race-to-faction catalogue. */
final class CharacterFaction
{
    private const ALLIANCE_RACES = [
        1,
        3,
        4,
        7,
        11,
        22,
        25,
        29,
        30,
        32,
        34,
        37,
        52,
        85,
        86,
    ];

    private const HORDE_RACES = [
        2,
        5,
        6,
        8,
        9,
        10,
        26,
        27,
        28,
        31,
        35,
        36,
        70,
        84,
        91,
    ];

    public static function forRace(int $race): int
    {
        if (in_array($race, self::ALLIANCE_RACES, true)) {
            return 1;
        }
        if (in_array($race, self::HORDE_RACES, true)) {
            return 2;
        }

        return 0;
    }

    public static function allows(int $race, int $requiredFaction): bool
    {
        return $requiredFaction === 0
            || self::forRace($race) === $requiredFaction;
    }
}
