<?php

namespace FusionGen\Installation;

use FusionGen\Configuration\PhpArrayExporter;
use FusionGen\Configuration\EncryptedConnectionConfiguration;
use RuntimeException;
use Throwable;

/** Atomically writes private CMS/Auth database configuration after validation. */
final class ConnectionConfigurationWriter
{
    public function __construct(private readonly string $path)
    {
    }

    /** @param array<string, mixed> $cms
     *  @param array<string, mixed> $account
     */
    public function write(array $cms, array $account, ?string $upgradeKey = null): void
    {
        if (is_link($this->path)) {
            throw new RuntimeException('Connection configuration must not be a symbolic link.');
        }

        $directory = dirname($this->path);
        if (!is_dir($directory) || !is_writable($directory)) {
            throw new RuntimeException('Connection configuration directory is not writable.');
        }

        $configuration = [
            'default' => $this->connection($cms),
            'account' => $this->connection($account),
            'encryption' => $upgradeKey !== null
                ? $this->upgradeEncryptionConfiguration($upgradeKey)
                : ($this->existingEncryptionConfiguration()
                ?? $this->newEncryptionConfiguration()),
        ];
        $this->store($configuration);
    }

    /** Encrypts an existing installation without changing any connection or realm key. */
    public function protect(): void
    {
        $configuration = EncryptedConnectionConfiguration::read($this->path);
        if (!EncryptedConnectionConfiguration::isProtected($this->path)) {
            $this->store($configuration);
        }
    }

    private function store(array $configuration): void
    {
        if (is_link($this->path)) {
            throw new RuntimeException('Connection configuration must not be a symbolic link.');
        }
        $envelope = EncryptedConnectionConfiguration::encode($this->path, $configuration);
        $temporary = tempnam(dirname($this->path), 'fusiongen-db-');
        if ($temporary === false) {
            throw new RuntimeException('Connection configuration cannot be prepared.');
        }

        $contents = '<?php' . PHP_EOL . PHP_EOL . 'return ' . PhpArrayExporter::export($envelope) . ';' . PHP_EOL;
        if (file_put_contents($temporary, $contents, LOCK_EX) === false) {
            if (is_file($temporary)) {
                unlink($temporary);
            }

            throw new RuntimeException('Connection configuration cannot be written.');
        }

        @chmod($temporary, 0600);
        $backup = null;
        if (is_file($this->path)) {
            $backup = $this->path . '.installer-backup-' . bin2hex(random_bytes(8));
            if (!rename($this->path, $backup)) {
                unlink($temporary);

                throw new RuntimeException('Existing connection configuration cannot be replaced.');
            }
        }

        if (!rename($temporary, $this->path)) {
            if ($backup !== null) {
                rename($backup, $this->path);
            }
            if (is_file($temporary)) {
                unlink($temporary);
            }

            throw new RuntimeException('Connection configuration cannot be written.');
        }
        if ($backup !== null && is_file($backup)) {
            unlink($backup);
        }

        @chmod($this->path, 0600);
        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate($this->path, true);
        }
    }

    /** Adds the encryption key to an existing pre-encryption connection config. */
    public function ensureEncryptionKey(): void
    {
        if (!is_file($this->path)) {
            throw new RuntimeException('Connection configuration does not exist.');
        }
        $configuration = EncryptedConnectionConfiguration::read($this->path);
        if (!is_array($configuration)) {
            throw new RuntimeException('Connection configuration must return an array.');
        }

        $existing = $configuration['encryption']['key'] ?? null;
        if (is_string($existing)) {
            $decoded = str_starts_with($existing, 'base64:')
                ? base64_decode(substr($existing, 7), true)
                : false;
            if (!is_string($decoded) || strlen($decoded) !== 32) {
                throw new RuntimeException('The existing realm encryption key is invalid.');
            }

            return;
        }

        $configuration['encryption'] = [
            'key' => 'base64:' . base64_encode(random_bytes(32)),
            'previous_keys' => [],
        ];
        $this->store($configuration);
    }

    /** @param array<string, mixed> $input
     *  @return array<string, mixed>
     */
    private function connection(array $input): array
    {
        return [
            'hostname' => (string) $input['hostname'],
            'username' => (string) $input['username'],
            'password' => (string) $input['password'],
            'database' => (string) $input['database'],
            'port' => (int) $input['port'],
            'DBDriver' => 'MySQLi',
            'DBDebug' => false,
            'charset' => 'utf8mb4',
            'DBCollat' => 'utf8mb4_unicode_ci',
            'strictOn' => true,
            'pConnect' => false,
        ];
    }

    /** @return array{key: string, previous_keys: list<string>}|null */
    private function existingEncryptionConfiguration(): ?array
    {
        if (!is_file($this->path)) {
            return null;
        }

        try {
            $configuration = EncryptedConnectionConfiguration::read($this->path);
        } catch (\ParseError) {
            // Recover an incomplete first installer write, but never suppress crypto/key failures.
            return null;
        } catch (Throwable) {
            throw new RuntimeException('Existing private connection configuration could not be read.');
        }
        if (!is_array($configuration)) {
            return null;
        }

        $key = $configuration['encryption']['key'] ?? null;
        $decoded = is_string($key) && str_starts_with($key, 'base64:')
            ? base64_decode(substr($key, 7), true)
            : false;
        if (!is_string($decoded) || strlen($decoded) !== 32) {
            return null;
        }

        $previousKeys = $configuration['encryption']['previous_keys'] ?? [];
        if (!is_array($previousKeys) || array_filter($previousKeys, 'is_string') !== $previousKeys) {
            $previousKeys = [];
        }

        return [
            'key' => $key,
            'previous_keys' => array_values($previousKeys),
        ];
    }

    /** @return array{key: string, previous_keys: list<string>} */
    private function newEncryptionConfiguration(): array
    {
        return [
            'key' => 'base64:' . base64_encode(random_bytes(32)),
            'previous_keys' => [],
        ];
    }

    private function upgradeEncryptionConfiguration(string $key): array
    {
        $decoded = base64_decode($key, true);
        if (!is_string($decoded) || strlen($decoded) !== 32) {
            throw new RuntimeException('Invalid upgrade encryption key.');
        }
        return ['key' => 'base64:' . $key, 'previous_keys' => []];
    }
}
