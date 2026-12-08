<?php

declare(strict_types=1);

namespace FusionGen\Installation;

use CodeIgniter\Database\BaseConnection;
use RuntimeException;

/** Deliberately exposes no write API for the legacy database. Use SELECT-only credentials. */
final class V2DatabaseSource
{
    public function __construct(private readonly BaseConnection $database)
    {
        $database->initialize();
        $database->query('SET SESSION TRANSACTION READ ONLY');
    }

    public function name(): string
    {
        return (string) $this->database->query('SELECT DATABASE() AS name')->getRowArray()['name'];
    }

    public function __destruct()
    {
        $this->database->close();
    }

    public static function identifier(string $name): string
    {
        if (!preg_match('/^[a-zA-Z0-9_]{1,64}$/D', $name)) {
            throw new RuntimeException('upgradeUnsupportedIdentifier');
        }
        return '`' . $name . '`';
    }

    /** @return array<string, array{sql: string, columns: list<string>, count: int}> */
    public function inventory(): array
    {
        $tables = [];
        foreach ($this->database->query('SHOW FULL TABLES')->getResultArray() as $row) {
            $values = array_values($row);
            $name = (string) $values[0];
            if ($values[1] !== 'BASE TABLE' || str_starts_with($name, 'fg_v2_')) {
                throw new RuntimeException('upgradeUnsupportedObjects');
            }
            $id = self::identifier($name);
            $create = array_values($this->database->query('SHOW CREATE TABLE ' . $id)->getRowArray())[1];
            // No views, triggers, routines, external engines, external files or cross-schema references.
            if (!preg_match('/^CREATE TABLE ' . preg_quote($id, '/') . ' \(/', $create)
                || !preg_match('/\) ENGINE=(InnoDB|MyISAM)\b/i', $create)
                || preg_match('/\b(DIRECTORY|TABLESPACE|PARTITION|CONNECTION|SYSTEM VERSIONING)\b|;|\/\*!/i', $create)) {
                throw new RuntimeException('upgradeUnsupportedObjects');
            }
            // Recreate data tables, never copy foreign keys which could reference the original schema.
            $create = preg_replace('/,?\n\s*CONSTRAINT[^\n]+/', '', $create);
            $columns = [];
            $bits = [];
            foreach ($this->database->query('SHOW FULL COLUMNS FROM ' . $id)->getResultArray() as $field) {
                // MySQL marks ordinary CURRENT_TIMESTAMP defaults as DEFAULT_GENERATED.
                // Those are not computed columns; keep rejecting actual generated columns.
                $extra = preg_replace('/\bDEFAULT_GENERATED\b/', '', strtoupper((string) $field['Extra']));
                if (str_contains($extra, 'GENERATED')) {
                    throw new RuntimeException('upgradeUnsupportedObjects');
                }
                if (!preg_match('/^[a-zA-Z0-9_\[\]]{1,64}$/D', (string) $field['Field'])) {
                    throw new RuntimeException('upgradeUnsupportedIdentifier');
                }
                $columns[] = (string) $field['Field'];
                if (preg_match('/^bit\(/i', (string) $field['Type'])) $bits[] = (string) $field['Field'];
            }
            $tables[$name] = ['sql' => $create, 'columns' => $columns, 'bits' => $bits,
                'count' => (int) $this->database->query('SELECT COUNT(*) AS n FROM ' . $id)->getRowArray()['n']];
        }
        foreach (['account_data', 'realms', 'articles', 'pages', 'acl_groups'] as $required) {
            if (!isset($tables[$required])) {
                throw new RuntimeException('upgradeNotV2');
            }
        }
        if (isset($tables['fg_package_installations'])) {
            throw new RuntimeException('upgradeNotV2');
        }
        return $tables;
    }

    /** @return list<array<string, mixed>> */
    public function rows(string $table, int $offset, int $limit = 1000): array
    {
        return $this->database->query('SELECT * FROM ' . self::identifier($table)
            . ' LIMIT ' . max(1, min(1000, $limit)) . ' OFFSET ' . max(0, $offset))->getResultArray();
    }

    /** @return list<string> */
    public function protectedDatabaseNames(): array
    {
        $names = [$this->name()];
        foreach ($this->database->query('SELECT * FROM `realms`')->getResultArray() as $realm) {
            foreach (['char_database', 'world_database'] as $field) {
                if (is_string($realm[$field] ?? null)) {
                    $names[] = $realm[$field];
                }
            }
        }
        return array_map('strtolower', $names);
    }
}
