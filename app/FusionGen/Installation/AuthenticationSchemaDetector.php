<?php

declare(strict_types=1);

namespace FusionGen\Installation;

use CodeIgniter\Database\BaseConnection;
use FusionGen\Emulators\CoreDefinition;
use FusionGen\Emulators\EmulatorRegistry;
use RuntimeException;
use Throwable;

/** Ranks emulator definitions against the configured authentication schema. */
final class AuthenticationSchemaDetector
{
    private const AUTH_TABLES = [
        'account',
        'account_access',
        'account_banned',
        'ip_banned',
    ];

    private const REQUIRED_ACCOUNT_FIELDS = [
        'id',
        'username',
        'email',
        'expansion',
    ];

    private const CREDENTIAL_FIELDS = [
        'sha_pass_hash',
        'verifier',
        'salt',
    ];

    /** @var array<string, array<string, true>> */
    private array $fields = [];

    /** @param BaseConnection $database Configured authentication connection. */
    public function __construct(private readonly BaseConnection $database)
    {
    }

    /**
     * @return list<array{
     *     slug: string,
     *     label: string,
     *     compatible: bool,
     *     complete: bool,
     *     coverage: int,
     *     missingRequired: int,
     *     missingOptional: int
     * }>
     */
    public function detect(): array
    {
        $this->fields = [];

        try {
            $tables = array_fill_keys($this->database->listTables(), true);
        } catch (Throwable $exception) {
            throw new RuntimeException(
                'The authentication database schema could not be read.',
                0,
                $exception,
            );
        }

        $matches = [];
        foreach (EmulatorRegistry::slugs() as $slug) {
            $definition = EmulatorRegistry::for($slug);
            if ($definition->accountCredentials === null) {
                continue;
            }

            $matches[] = $this->match($definition, $tables);
        }

        usort($matches, static function (array $left, array $right): int {
            foreach (['compatible', 'complete', 'coverage'] as $field) {
                $comparison = $right[$field] <=> $left[$field];
                if ($comparison !== 0) {
                    return $comparison;
                }
            }

            $comparison = $left['missingRequired'] <=> $right['missingRequired'];
            if ($comparison !== 0) {
                return $comparison;
            }

            return strcasecmp($left['label'], $right['label']);
        });

        return $matches;
    }

    /**
     * @param array<string, true> $tables
     * @return array{
     *     slug: string,
     *     label: string,
     *     compatible: bool,
     *     complete: bool,
     *     coverage: int,
     *     missingRequired: int,
     *     missingOptional: int
     * }
     */
    private function match(CoreDefinition $definition, array $tables): array
    {
        $required = [];
        $optional = [];
        $accountTable = $definition->table('account');
        $required['table:' . $accountTable] = isset($tables[$accountTable]);

        $accountColumns = $definition->columnMappings('account');
        foreach (self::REQUIRED_ACCOUNT_FIELDS as $field) {
            $physical = $accountColumns[$field] ?? null;
            $key = 'column:' . $accountTable . '.' . ($physical ?? $field);
            $required[$key] = is_string($physical)
                && isset($tables[$accountTable])
                && $this->hasColumn($accountTable, $physical);
        }

        $credentials = $definition->accountCredentials;
        foreach (array_filter([
            $credentials?->passwordColumn,
            $credentials?->saltColumn,
        ], 'is_string') as $physical) {
            $required['column:' . $accountTable . '.' . $physical] =
                isset($tables[$accountTable])
                && $this->hasColumn($accountTable, $physical);
        }

        $requiredPhysical = $this->physicalRequirements($required);
        foreach ($accountColumns as $logical => $physical) {
            if (
                in_array($logical, self::CREDENTIAL_FIELDS, true)
                || in_array($physical, $requiredPhysical, true)
            ) {
                continue;
            }

            $optional['column:' . $accountTable . '.' . $physical] =
                isset($tables[$accountTable])
                && $this->hasColumn($accountTable, $physical);
        }

        if ($definition->accountTotp !== null) {
            $physical = $definition->accountTotp->column;
            $optional['column:' . $accountTable . '.' . $physical] =
                isset($tables[$accountTable])
                && $this->hasColumn($accountTable, $physical);
        }

        foreach (self::AUTH_TABLES as $logical) {
            if ($logical === 'account' || !$definition->hasTable($logical)) {
                continue;
            }

            $physicalTable = $definition->table($logical);
            $optional['table:' . $physicalTable] = isset($tables[$physicalTable]);
            foreach ($definition->columnMappings($logical) as $physicalColumn) {
                $optional['column:' . $physicalTable . '.' . $physicalColumn] =
                    isset($tables[$physicalTable])
                    && $this->hasColumn($physicalTable, $physicalColumn);
            }
        }

        $missingRequired = count(array_filter(
            $required,
            static fn (bool $present): bool => !$present,
        ));
        $missingOptional = count(array_filter(
            $optional,
            static fn (bool $present): bool => !$present,
        ));
        $requirements = [...$required, ...$optional];
        $present = count(array_filter($requirements));
        $coverage = $requirements === []
            ? 100
            : (int) round(($present / count($requirements)) * 100);

        return [
            'slug' => $definition->slug,
            'label' => $definition->displayName,
            'compatible' => $missingRequired === 0,
            'complete' => $missingRequired === 0 && $missingOptional === 0,
            'coverage' => $coverage,
            'missingRequired' => $missingRequired,
            'missingOptional' => $missingOptional,
        ];
    }

    private function hasColumn(string $table, string $column): bool
    {
        if (!isset($this->fields[$table])) {
            try {
                $this->fields[$table] = array_fill_keys(
                    array_map('strtolower', $this->database->getFieldNames($table)),
                    true,
                );
            } catch (Throwable) {
                $this->fields[$table] = [];
            }
        }

        return isset($this->fields[$table][strtolower($column)]);
    }

    /**
     * @param array<string, bool> $requirements
     * @return list<string>
     */
    private function physicalRequirements(array $requirements): array
    {
        $columns = [];
        foreach (array_keys($requirements) as $requirement) {
            if (!str_starts_with($requirement, 'column:')) {
                continue;
            }

            $separator = strrpos($requirement, '.');
            if ($separator !== false) {
                $columns[] = substr($requirement, $separator + 1);
            }
        }

        return $columns;
    }
}
