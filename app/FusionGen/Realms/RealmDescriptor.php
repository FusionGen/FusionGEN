<?php

namespace FusionGen\Realms;

use InvalidArgumentException;
use FusionGen\Emulators\EmulatorRegistry;

/** Immutable, non-credential realm metadata read from the CMS realms table. */
final class RealmDescriptor
{
    /** @var array<int, list<int>> */
    private const EXPANSION_RACE_IDS = [
        0 => [1, 2, 3, 4, 5, 6, 7, 8],
        1 => [1, 2, 3, 4, 5, 6, 7, 8, 10, 11],
        2 => [1, 2, 3, 4, 5, 6, 7, 8, 10, 11],
        3 => [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 22],
        4 => [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 22, 24, 25, 26],
        5 => [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 22, 24, 25, 26],
        6 => [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 22, 24, 25, 26],
        7 => [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 22, 24, 25, 26, 27, 28, 29, 30, 31, 32, 34, 35, 36, 37],
        8 => [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 22, 24, 25, 26, 27, 28, 29, 30, 31, 32, 34, 35, 36, 37],
        9 => [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 22, 24, 25, 26, 27, 28, 29, 30, 31, 32, 34, 35, 36, 37, 52, 70],
        10 => [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 22, 24, 25, 26, 27, 28, 29, 30, 31, 32, 34, 35, 36, 37, 52, 70, 84, 85],
        11 => [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 22, 24, 25, 26, 27, 28, 29, 30, 31, 32, 34, 35, 36, 37, 52, 70, 84, 85, 86, 91],
    ];

    /** @var array<int, list<int>> */
    private const EXPANSION_CLASS_IDS = [
        0 => [1, 2, 3, 4, 5, 7, 8, 9, 11],
        1 => [1, 2, 3, 4, 5, 7, 8, 9, 11],
        2 => [1, 2, 3, 4, 5, 6, 7, 8, 9, 11],
        3 => [1, 2, 3, 4, 5, 6, 7, 8, 9, 11],
        4 => [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11],
        5 => [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11],
        6 => [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12],
        7 => [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12],
        8 => [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12],
        9 => [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13],
        10 => [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13],
        11 => [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13],
    ];

    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $emulator,
        public readonly int $expansion = 2,
    ) {
        if ($id <= 0 || $emulator === '' || $expansion < 0 || $expansion > 11) {
            throw new InvalidArgumentException('Realm metadata is invalid.');
        }
    }

    /** @return list<int> */
    public function availableClassIds(): array
    {
        return self::EXPANSION_CLASS_IDS[$this->expansion];
    }

    /** @return list<int> */
    public function availableRaceIds(): array
    {
        return self::EXPANSION_RACE_IDS[$this->expansion];
    }

    public function cacheIdentity(): string
    {
        return $this->id . '_' . $this->emulator . '_' . $this->expansion;
    }

    /** Item reference-data partition; a client edition is not a realm expansion. */
    public function itemDataEdition(): int
    {
        return EmulatorRegistry::for($this->emulator)->itemDataEdition ?? $this->expansion;
    }
}
