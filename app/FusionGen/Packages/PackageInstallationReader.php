<?php

namespace FusionGen\Packages;

interface PackageInstallationReader
{
    /** @return array<string, array<string, mixed>> keyed by package slug */
    public function recordsFor(PackageType $type): array;
}
