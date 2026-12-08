<?php

namespace FusionGen\Packages;

interface ManifestValidator
{
    /** @param array<string, mixed> $manifest */
    public function validate(PackageType $type, string $slug, array $manifest): void;
}
