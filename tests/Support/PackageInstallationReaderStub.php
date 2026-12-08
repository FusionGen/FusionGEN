<?php

namespace Tests\Support;

use FusionGen\Packages\PackageInstallationReader;
use FusionGen\Packages\PackageType;

final class PackageInstallationReaderStub implements PackageInstallationReader
{
    /** @param array<string, array<string, mixed>> $records */
    public function __construct(private readonly array $records)
    {
    }

    public function recordsFor(PackageType $type): array
    {
        return $this->records;
    }
}
