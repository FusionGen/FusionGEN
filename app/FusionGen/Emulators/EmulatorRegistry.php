<?php

namespace FusionGen\Emulators;

use InvalidArgumentException;

/** Resolves a configured realm slug to its current, Core-specific definition. */
final class EmulatorRegistry
{
    /** @var array<string, CoreDefinition> */
    private static array $instances = [];

    /** @var array<string, class-string> */
    private const DEFINITIONS = [
        'azerothcore' => Definitions\AzerothCore::class,
        'azerothcore_old' => Definitions\AzerothCoreOld::class,
        'cmangos' => Definitions\CMaNGOS::class,
        'mangos_one_two' => Definitions\MangosOneTwo::class,
        'mangos_three' => Definitions\MangosThree::class,
        'mangos_zero' => Definitions\MangosZero::class,
        'oregoncore' => Definitions\OregonCore::class,
        'skyfire' => Definitions\SkyFire::class,
        'skyfire_old' => Definitions\SkyFireOld::class,
        'trinity' => Definitions\Trinity::class,
        'trinity_bfa' => Definitions\TrinityBfa::class,
        'trinity_cata' => Definitions\TrinityCata::class,
        'trinity_cata_preservation' => Definitions\TrinityCataPreservation::class,
        'trinity_cataclassic' => Definitions\TrinityCataClassic::class,
        'trinity_df' => Definitions\TrinityDragonflight::class,
        'trinity_forever' => Definitions\TrinityForever::class,
        'trinity_legion' => Definitions\TrinityLegion::class,
        'trinity_mid' => Definitions\TrinityMidnight::class,
        'trinity_old' => Definitions\TrinityOld::class,
        'trinity_sl' => Definitions\TrinityShadowlands::class,
        'trinity_tww' => Definitions\TrinityWarWithin::class,
        'trinity_wotlkclassic' => Definitions\TrinityWotlkClassic::class,
        'vmangos' => Definitions\VMaNGOS::class,
    ];

    public static function for(string $slug): CoreDefinition
    {
        if (isset(self::$instances[$slug])) {
            return self::$instances[$slug];
        }

        $definition = self::DEFINITIONS[$slug] ?? null;
        if ($definition === null) {
            throw new InvalidArgumentException('The configured emulator has no native definition.');
        }

        $core = $definition::definition();
        if ($core->slug !== $slug) {
            throw new InvalidArgumentException('The emulator definition slug does not match its registry key.');
        }

        return self::$instances[$slug] = $core;
    }

    /** @return list<string> */
    public static function slugs(): array
    {
        return array_keys(self::DEFINITIONS);
    }

    /** @return array<string, string> */
    public static function labels(): array
    {
        $labels = [];
        foreach (self::slugs() as $slug) {
            $labels[$slug] = self::for($slug)->displayName;
        }

        return $labels;
    }
}
