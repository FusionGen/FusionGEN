<?php

namespace Modules\Store\Services;

use CodeIgniter\Database\BaseConnection;
use FusionGen\Realms\RealmCharacterDatabase;
use FusionGen\Realms\RealmDescriptor;
use RuntimeException;

/** Executes explicitly enabled operator-authored mutations with user values bound. */
final class StoreQueryExecutor
{
    public function __construct(
        private readonly BaseConnection $cms,
        private readonly BaseConnection $accounts,
        private readonly RealmCharacterDatabase $characters,
    ) {
    }

    public function execute(
        string $query,
        string $database,
        int $accountId,
        ?int $characterId,
        RealmDescriptor $realm,
    ): void {
        $query = $this->assertSafeTemplate($query);
        $values = [
            'ACCOUNT' => $accountId,
            'CHARACTER' => $characterId,
            'REALM' => $realm->id,
        ];
        $bindings = [];
        $prepared = preg_replace_callback('/\{(ACCOUNT|CHARACTER|REALM)\}/', static function (array $match) use (&$bindings, $values): string {
            $value = $values[$match[1]];
            if ($value === null) {
                throw new RuntimeException('The configured query requires a character.');
            }
            $bindings[] = $value;

            return '?';
        }, $query);
        if (!is_string($prepared)) {
            throw new RuntimeException('The configured store query is invalid.');
        }

        $connection = match ($database) {
            'cms' => $this->cms,
            'realmd' => $this->accounts,
            'realm' => $this->characters->connection($realm),
            default => throw new RuntimeException('The configured store query database is invalid.'),
        };
        if ($connection->query($prepared, $bindings) === false) {
            throw new RuntimeException('The configured store query could not be executed.');
        }
    }

    public function assertSafeTemplate(string $query): string
    {
        $query = rtrim(trim($query), "; \t\n\r\0\x0B");
        if (
            $query === ''
            || strlen($query) > 16_384
            || str_contains($query, ';')
            || preg_match('/(?:--|#|\/\*)/', $query) === 1
            || preg_match('/^(?:UPDATE|INSERT|DELETE|REPLACE)\b/i', $query) !== 1
            || preg_match('/\b(?:INTO\s+OUTFILE|INTO\s+DUMPFILE|LOAD_FILE|SLEEP|BENCHMARK)\s*\(/i', $query) === 1
            || (!str_contains($query, '{ACCOUNT}') && !str_contains($query, '{CHARACTER}'))
        ) {
            throw new RuntimeException('The configured store query violates the safe-query policy.');
        }
        if (preg_match('/\{(?!ACCOUNT\}|CHARACTER\}|REALM\})[A-Z_]+\}/', $query) === 1) {
            throw new RuntimeException('The configured store query has an unknown placeholder.');
        }

        return $query;
    }
}
