<?php

namespace FusionGen\Assets;

use FusionGen\Packages\PackageType;

interface AssetRegistry
{
    /** @return array<string, array<string, mixed>> */
    public function recordsFor(PackageType $type, string $slug): array;

    /** @param array<string, scalar> $record */
    public function upsert(PackageType $type, string $slug, array $record): void;

    public function delete(PackageType $type, string $slug, string $sourcePath): void;
}
