<?php

namespace FusionGen\Modules;

/** Modules required to boot and administer an installed FusionGEN instance. */
final class EssentialModules
{
    /** @var list<string> */
    private const SLUGS = ['admin', 'errors'];

    public static function contains(string $slug): bool
    {
        return in_array($slug, self::SLUGS, true);
    }
}
