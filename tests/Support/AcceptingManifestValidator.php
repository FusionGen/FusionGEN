<?php

namespace Tests\Support;

use FusionGen\Packages\ManifestValidator;
use FusionGen\Packages\PackageType;

final class AcceptingManifestValidator implements ManifestValidator
{
    /** @var list<array{type: PackageType, slug: string, manifest: array<string, mixed>}> */
    public array $validations = [];

    public function validate(PackageType $type, string $slug, array $manifest): void
    {
        $this->validations[] = compact('type', 'slug', 'manifest');
    }
}
