<?php

declare(strict_types=1);

namespace Modules\Admin\Services;

use Closure;
use RuntimeException;

/** Discovers physical databases without opening realm connections or exposing passwords to views. */
final class DatabaseBackupCatalog
{
    private array $targets = [];
    private array $connections = [];

    public function __construct(array $cms, array $auth, array $realms, private readonly Closure $decrypt)
    {
        $this->add($cms, 'CMS', true);
        $this->add($auth, 'Auth');
        foreach ($realms as $realm) {
            foreach (['char' => 'Characters', 'world' => 'World'] as $role => $label) {
                $field = 'override_password_' . $role;
                $encrypted = (string) (($realm[$field] ?? '') ?: ($realm['password'] ?? ''));
                $passwordField = !empty($realm[$field]) ? $field : 'password';
                $usernameField = !empty($realm['override_username_' . $role]) ? 'override_username_' . $role : 'username';
                $encryptedUsername = (string) ($realm[$usernameField] ?? '');
                $id = (int) $realm['id'];
                $this->add([
                    'DBDriver' => 'MySQLi',
                    'hostname' => (string) (($realm['override_hostname_' . $role] ?? '') ?: $realm['hostname']),
                    'username' => fn (): string => ($this->decrypt)($encryptedUsername, $id, $usernameField),
                    'port' => (int) (($realm['override_port_' . $role] ?? 0) ?: 3306),
                    'database' => (string) ($realm[$role . '_database'] ?? ''),
                    'password' => fn (): string => ($this->decrypt)($encrypted, $id, $passwordField),
                ], $label . ' — ' . (string) $realm['realmName']);
            }
        }
    }

    private function add(array $config, string $usage, bool $cms = false): void
    {
        if (empty($config['database']) || empty($config['hostname'])) return;
        $id = self::identity($config);
        if (isset($this->targets[$id])) {
            $this->targets[$id]['uses'][] = $usage;
            return;
        }
        $this->connections[$id] = $config;
        $this->targets[$id] = ['id' => $id, 'database' => (string) $config['database'], 'uses' => [$usage], 'cms' => $cms];
    }

    public static function identity(array $config): string
    {
        // Database names remain case-sensitive. DNS aliases are deliberately not guessed.
        return hash('sha256', json_encode([
            strtolower((string) $config['hostname']), (int) (($config['port'] ?? 0) ?: 3306),
            (string) $config['database'],
        ], JSON_THROW_ON_ERROR));
    }

    public function all(): array { return array_values($this->targets); }

    public function configuration(string $id): array
    {
        $config = $this->connections[$id] ?? throw new RuntimeException('backup_target_missing');
        if (($config['DBDriver'] ?? '') !== 'MySQLi' || !empty($config['DSN']) || !empty($config['failover'])) {
            throw new RuntimeException('backup_connection_unsupported');
        }
        foreach (['username', 'password'] as $field) {
            if (is_callable($config[$field] ?? null)) $config[$field] = ($config[$field])();
        }
        return $config;
    }
}
