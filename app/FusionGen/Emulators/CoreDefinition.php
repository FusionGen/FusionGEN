<?php

namespace FusionGen\Emulators;

use InvalidArgumentException;

/** Immutable data owned by one concrete emulator file. It contains no fallback mappings. */
final class CoreDefinition
{
    /**
     * @param array<string, string> $tables
     * @param array<string, array<string, string>> $columns
     * @param array<string, string> $queries
     */
    public function __construct(
        public readonly string $slug,
        public readonly string $displayName,
        private readonly array $tables,
        private readonly array $columns,
        private readonly array $queries,
        public readonly ?EmulatorAccountDefinition $accountCredentials,
        public readonly EmulatorConsoleDefinition $console,
        public readonly ?EmulatorTotpDefinition $accountTotp = null,
        public readonly ?int $itemDataEdition = null,
    ) {
    }

    public function table(string $name): string
    {
        return $this->tables[$name] ??
            throw new InvalidArgumentException(
                "{$this->slug} has no table mapping for {$name}.",
            );
    }

    public function hasTable(string $name): bool
    {
        return isset($this->tables[$name]);
    }

    /** @return array<string, string> */
    public function tableMappings(): array
    {
        return $this->tables;
    }

    /** Database ownership is independent of the physical table spelling. */
    public function databaseForTable(string $name): string
    {
        $this->table($name);

        return match ($name) {
            'account', 'account_access', 'account_banned', 'ip_banned',
            'battlenet_accounts', 'account_logons' => 'auth',
            'item_template', 'creature_template' => 'world',
            default => 'characters',
        };
    }

    public function databaseForQuery(string $name): string
    {
        $this->query($name);

        return match ($name) {
            'account_by_id', 'get_account', 'get_account_id', 'get_banned',
            'get_ip_banned', 'get_rank', 'sidebox_server_uptime' => 'auth',
            'get_item', 'get_creature' => 'world',
            default => 'characters',
        };
    }

    public function column(string $table, string $name): string
    {
        return $this->columns[$table][$name] ??
            throw new InvalidArgumentException(
                "{$this->slug} has no column mapping for {$table}.{$name}.",
            );
    }

    public function hasColumn(string $table, string $name): bool
    {
        return isset($this->columns[$table][$name]);
    }

    /** @return array<string, string> */
    public function columnMappings(string $table): array
    {
        return $this->columns[$table] ?? [];
    }

    public function ownsPhysicalColumn(string $table, string $column): bool
    {
        return in_array($column, $this->columns[$table] ?? [], true);
    }

    public function query(string $name): string
    {
        return $this->queries[$name] ??
            throw new InvalidArgumentException(
                "{$this->slug} has no query mapping for {$name}.",
            );
    }

    public function hasQuery(string $name): bool
    {
        return isset($this->queries[$name]);
    }

    /** @return array<string, string> */
    public function queryMappings(): array
    {
        return $this->queries;
    }
}
