<?php

declare(strict_types=1);

namespace FusionGen\Installation;

use CodeIgniter\Database\MigrationRunner;
use RuntimeException;

/** Applies only the application's native CI4 migrations after the base CMS schema. */
final class NativeMigrationInstaller
{
    public function __construct(private readonly MigrationRunner $migrations)
    {
    }

    public function apply(): void
    {
        if ($this->migrations->latest() !== true) {
            throw new RuntimeException('Native CI4 migrations could not be applied.');
        }
    }
}
