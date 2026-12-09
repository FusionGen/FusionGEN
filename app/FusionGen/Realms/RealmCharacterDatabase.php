<?php

namespace FusionGen\Realms;

use CodeIgniter\Cache\CacheInterface;
use CodeIgniter\Database\BaseConnection;
use Config\Database;
use RuntimeException;
use Throwable;

/**
 * Opens a character-database connection from the existing per-realm CMS
 * configuration. Realm credentials deliberately remain in the `realms` table.
 */
final class RealmCharacterDatabase
{
    private const FAILURE_CACHE_TTL = 10;

    /** @var array<string, BaseConnection> */
    private array $connections = [];

    /** @var array<string, true> */
    private array $failures = [];

    public function __construct(
        private readonly BaseConnection $cms,
        private readonly RealmCredentialCipher $credentials,
        private readonly RealmDatabaseEndpointGuard $endpoints,
        private readonly CacheInterface $cache,
    ) {
    }

    public function connection(RealmDescriptor $realm): BaseConnection
    {
        $identity = $realm->cacheIdentity();
        if (isset($this->connections[$identity])) {
            return $this->connections[$identity];
        }

        $row = $this->cms->table('realms')
            ->select('hostname, username, password, char_database, override_port_char, override_username_char, override_password_char, override_hostname_char')
            ->where('id', $realm->id)
            ->limit(1)
            ->get()
            ->getRowArray();

        if (!is_array($row)) {
            throw new RuntimeException('Configured realm no longer exists.');
        }

        $failureKey = $this->failureKey($realm->id, $row);
        if ($this->recentlyFailed($failureKey)) {
            throw new RuntimeException('Character database is temporarily unavailable.');
        }

        try {
            $configuration = $this->connectionConfiguration($row, $realm->id);
            $this->endpoints->assertReachable(
                $configuration['hostname'],
                $configuration['port'],
            );
            $connection = Database::connect($configuration, false);
            $connection->initialize();
            $this->forgetFailure($failureKey);

            return $this->connections[$identity] = $connection;
        } catch (Throwable $exception) {
            $this->rememberFailure($failureKey);
            log_message('error', 'Character database connection for realm {realm} failed: {type}', [
                'realm' => $realm->id,
                'type' => get_debug_type($exception),
            ]);

            throw new RuntimeException('Character database is unavailable.', 0, $exception);
        }
    }

    /** @param array<string, mixed> $realm */
    private function connectionConfiguration(array $realm, int $realmId): array
    {
        $hostname = $this->overrideOrBase($realm, 'hostname');
        $username = $this->requiredString(
            $this->credentials->decryptField($realm, $realmId, 'override_username_char', 'username'),
            'username',
        );
        $password = $this->password($realm, $realmId, 'char');
        $database = $this->requiredString($realm['char_database'] ?? null, 'characters database');

        return [
            'DSN' => '',
            'hostname' => $hostname,
            'username' => $username,
            'password' => $password,
            'database' => $database,
            'DBDriver' => 'MySQLi',
            'DBPrefix' => '',
            'pConnect' => false,
            'DBDebug' => false,
            'charset' => 'utf8mb4',
            'DBCollat' => 'utf8mb4_unicode_ci',
            'swapPre' => '',
            'encrypt' => false,
            'compress' => false,
            'strictOn' => true,
            'failover' => [],
            'port' => $this->port($realm['override_port_char'] ?? null),
        ];
    }

    /** @param array<string, mixed> $realm */
    private function password(array $realm, int $realmId, string $database): string
    {
        $overrideField = 'override_password_' . $database;
        $override = is_string($realm[$overrideField] ?? null) ? $realm[$overrideField] : null;

        return $override !== null && $override !== ''
            ? $this->credentials->decrypt($override, $realmId, $overrideField)
            : $this->credentials->decrypt(
                is_string($realm['password'] ?? null) ? $realm['password'] : null,
                $realmId,
                'password',
            );
    }

    /** @param array<string, mixed> $realm */
    private function overrideOrBase(array $realm, string $field): string
    {
        $override = $realm['override_' . $field . '_char'] ?? null;
        if (is_string($override) && trim($override) !== '') {
            return $override;
        }

        return $this->requiredString($realm[$field] ?? null, $field);
    }

    private function requiredString(mixed $value, string $field): string
    {
        if (!is_string($value) || trim($value) === '') {
            throw new RuntimeException('Realm ' . $field . ' configuration is missing.');
        }

        return $value;
    }

    private function port(mixed $value): int
    {
        $port = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]);

        return $port === false ? 3306 : $port;
    }

    /** @param array<string, mixed> $configuration */
    private function failureKey(int $realmId, array $configuration): string
    {
        return 'realm_character_db_failure_' . $realmId . '_' . hash('sha256', serialize($configuration));
    }

    private function recentlyFailed(string $key): bool
    {
        if (isset($this->failures[$key])) {
            return true;
        }

        try {
            return $this->cache->get($key) === true;
        } catch (Throwable) {
            return false;
        }
    }

    private function rememberFailure(string $key): void
    {
        $this->failures[$key] = true;
        try {
            $this->cache->save($key, true, self::FAILURE_CACHE_TTL);
        } catch (Throwable) {
        }
    }

    private function forgetFailure(string $key): void
    {
        unset($this->failures[$key]);
        try {
            $this->cache->delete($key);
        } catch (Throwable) {
        }
    }
}
