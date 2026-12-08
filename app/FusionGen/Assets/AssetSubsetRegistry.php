<?php

namespace FusionGen\Assets;

use FusionGen\Packages\PackageType;

/** Resolves only the asset paths needed by the current page. */
interface AssetSubsetRegistry extends AssetRegistry
{
    /**
     * @param list<string> $sourcePaths
     * @return array<string, array<string, mixed>> keyed by source path
     */
    public function recordsForPaths(PackageType $type, string $slug, array $sourcePaths): array;
}
