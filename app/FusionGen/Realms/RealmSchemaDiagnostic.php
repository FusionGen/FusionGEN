<?php

namespace FusionGen\Realms;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\BaseResult;
use Config\Database;
use FusionGen\Emulators\CoreDefinition;
use Throwable;

/** Compares one core definition with its configured character and world schemas. */
final class RealmSchemaDiagnostic
{
    /**
     * @param array<string, mixed> $characters
     * @param array<string, mixed> $world
     * @return list<array{database: string, kind: string, subject: string, detail: string}>
     */
    public function inspectConfiguration(
        CoreDefinition $definition,
        array $characters,
        array $world,
    ): array {
        $characterConnection = $this->connect($characters);
        $worldConnection = $this->connect($world);

        try {
            return $this->inspect(
                $definition,
                $characterConnection,
                $worldConnection,
            );
        } finally {
            $characterConnection?->close();
            $worldConnection?->close();
        }
    }

    /**
     * @return list<array{database: string, kind: string, subject: string, detail: string}>
     */
    public function inspect(
        CoreDefinition $definition,
        ?BaseConnection $characters,
        ?BaseConnection $world,
    ): array {
        $issues = [];
        if ($characters === null) {
            $issues[] = $this->issue('characters', 'unavailable', '', '');
        }
        if ($world === null) {
            $issues[] = $this->issue('world', 'unavailable', '', '');
        }

        foreach ($definition->tableMappings() as $logical => $physical) {
            $database = $definition->databaseForTable($logical);
            if ($database === 'auth') {
                continue;
            }

            $connection = $database === 'world' ? $world : $characters;
            if (!$connection instanceof BaseConnection) {
                continue;
            }

            $issues = [
                ...$issues,
                ...$this->inspectTable(
                    $connection,
                    $definition,
                    $database,
                    $logical,
                    $physical,
                ),
            ];
        }

        foreach ($definition->queryMappings() as $name => $query) {
            $database = $definition->databaseForQuery($name);
            if ($database === 'auth') {
                continue;
            }

            $connection = $database === 'world' ? $world : $characters;
            if (!$connection instanceof BaseConnection) {
                continue;
            }

            $issue = $this->inspectQuery($connection, $database, $name, $query);
            if ($issue !== null) {
                $issues[] = $issue;
            }
        }

        return array_slice($issues, 0, 200);
    }

    /**
     * @return list<array{database: string, kind: string, subject: string, detail: string}>
     */
    private function inspectTable(
        BaseConnection $connection,
        CoreDefinition $definition,
        string $database,
        string $logical,
        string $physical,
    ): array {
        try {
            if (!$connection->tableExists($physical)) {
                return [$this->issue($database, 'table', $physical, '')];
            }

            $fields = array_fill_keys($connection->getFieldNames($physical), true);
        } catch (Throwable $exception) {
            return [$this->issue(
                $database,
                'table',
                $physical,
                $this->safeDetail($exception->getMessage()),
            )];
        }

        $issues = [];
        foreach ($definition->columnMappings($logical) as $physicalColumn) {
            if (!isset($fields[$physicalColumn])) {
                $issues[] = $this->issue(
                    $database,
                    'column',
                    $physical . '.' . $physicalColumn,
                    '',
                );
            }
        }

        return $issues;
    }

    /** @return array{database: string, kind: string, subject: string, detail: string}|null */
    private function inspectQuery(
        BaseConnection $connection,
        string $database,
        string $name,
        string $query,
    ): ?array {
        if (!preg_match('/^\s*SELECT\b/i', $query)) {
            return null;
        }

        try {
            $binds = array_fill(0, substr_count($query, '?'), 1);
            $result = $connection->query('EXPLAIN ' . rtrim($query, "; \t\n\r\0\x0B"), $binds);
            if ($result instanceof BaseResult) {
                return null;
            }

            $error = $connection->error();

            return $this->issue(
                $database,
                'query',
                $name,
                $this->safeDetail((string) ($error['message'] ?? '')),
            );
        } catch (Throwable $exception) {
            return $this->issue(
                $database,
                'query',
                $name,
                $this->safeDetail($exception->getMessage()),
            );
        }
    }

    /** @param array<string, mixed> $configuration */
    private function connect(array $configuration): ?BaseConnection
    {
        $configuration += [
            'DBDriver' => 'MySQLi',
            'DBDebug' => false,
            'charset' => 'utf8mb4',
            'DBCollat' => 'utf8mb4_unicode_ci',
            'strictOn' => true,
            'pConnect' => false,
        ];

        try {
            $connection = Database::connect($configuration, false);
            $connection->initialize();

            return $connection;
        } catch (Throwable) {
            return null;
        }
    }

    /** @return array{database: string, kind: string, subject: string, detail: string} */
    private function issue(
        string $database,
        string $kind,
        string $subject,
        string $detail,
    ): array {
        return compact('database', 'kind', 'subject', 'detail');
    }

    private function safeDetail(string $detail): string
    {
        $detail = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', trim($detail)) ?? '';

        return mb_substr($detail, 0, 300, 'UTF-8');
    }
}
