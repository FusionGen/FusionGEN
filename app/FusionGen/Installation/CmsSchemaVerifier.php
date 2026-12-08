<?php

declare(strict_types=1);

namespace FusionGen\Installation;

use CodeIgniter\Database\BaseConnection;
use RuntimeException;

/** Rejects incomplete or legacy-contaminated fresh-install schemas. */
final class CmsSchemaVerifier
{
    public function __construct(private readonly BaseConnection $database)
    {
    }

    public function verifyBootstrap(): void
    {
        $this->verify(
            CmsSchemaDefinition::coreTables(),
            CmsSchemaDefinition::coreColumns(),
        );
    }

    public function verifyComplete(): void
    {
        $this->verify(
            CmsSchemaDefinition::requiredTables(),
            CmsSchemaDefinition::requiredColumns(),
        );
    }

    /**
     * @param list<string> $required
     * @param array<string, list<string>> $requiredColumns
     */
    private function verify(array $required, array $requiredColumns): void
    {
        $undefinedColumns = array_diff($required, array_keys($requiredColumns));
        if ($undefinedColumns !== []) {
            throw new RuntimeException(
                'The CMS schema definition has no columns for: '
                    . implode(', ', $undefinedColumns)
                    . '.',
            );
        }

        $tables = array_fill_keys($this->database->listTables(), true);
        $missing = array_values(array_filter(
            $required,
            static fn (string $table): bool => !isset($tables[$table]),
        ));
        $obsolete = array_values(array_filter(
            CmsSchemaDefinition::obsoleteTables(),
            static fn (string $table): bool => isset($tables[$table]),
        ));
        $missingColumns = [];
        foreach ($requiredColumns as $table => $columns) {
            if (!isset($tables[$table])) {
                continue;
            }

            $availableColumns = array_fill_keys(
                $this->database->getFieldNames($table),
                true,
            );
            foreach ($columns as $column) {
                if (!isset($availableColumns[$column])) {
                    $missingColumns[] = $table . '.' . $column;
                }
            }
        }

        if ($missing === [] && $missingColumns === [] && $obsolete === []) {
            return;
        }

        $problems = [];
        if ($missing !== []) {
            $problems[] = 'missing tables: ' . implode(', ', $missing);
        }
        if ($missingColumns !== []) {
            $problems[] = 'missing columns: ' . implode(', ', $missingColumns);
        }
        if ($obsolete !== []) {
            $problems[] = 'obsolete tables: ' . implode(', ', $obsolete);
        }

        throw new RuntimeException(
            'The installed CMS schema is inconsistent ('
                . implode('; ', $problems)
                . ').',
        );
    }
}
