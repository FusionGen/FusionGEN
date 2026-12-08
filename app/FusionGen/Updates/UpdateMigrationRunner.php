<?php

declare(strict_types=1);

namespace FusionGen\Updates;

use CodeIgniter\Database\MigrationRunner;
use RuntimeException;

/** Runs native CI4 migrations and verifies the signed target was recorded. */
final class UpdateMigrationRunner
{
    public function __construct(private readonly MigrationRunner $migrations)
    {
    }

    public function migrateTo(string $target): void
    {
        if ($this->migrations->latest() !== true) {
            throw new RuntimeException('FusionGEN database migrations could not be applied.');
        }
        foreach ($this->migrations->getHistory('default') as $migration) {
            if (is_object($migration) && ($migration->version ?? null) === $target) {
                return;
            }
        }

        throw new RuntimeException('The signed FusionGEN migration target was not reached.');
    }
}
