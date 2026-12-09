<?php

namespace FusionGen\Realms;

use CodeIgniter\Cache\CacheInterface;
use CodeIgniter\Database\BaseConnection;
use RuntimeException;

/** Native persistence for operator-managed records in the CMS `realms` table. */
final class RealmConfigurationRepository
{
    public function __construct(
        private readonly BaseConnection $database,
        private readonly RealmCredentialCipher $credentials,
        private readonly CacheInterface $cache,
    ) {
    }

    /** @return list<array{id: int, name: string, emulator: string, hostname: string, expansion: int}> */
    public function all(): array
    {
        return array_map(static fn (array $realm): array => [
            'id' => (int) $realm['id'],
            'name' => (string) $realm['realmName'],
            'emulator' => (string) $realm['emulator'],
            'hostname' => (string) $realm['hostname'],
            'expansion' => (int) ($realm['expansion'] ?? 2),
        ], $this->database->table('realms')
            ->select('id, realmName, emulator, hostname, expansion')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray());
    }

    /** @return array<string, string>|null */
    public function find(int $id): ?array
    {
        $realm = $this->database->table('realms')
            ->select([
                'id',
                'realmName',
                'hostname',
                'username',
                'char_database',
                'world_database',
                'cap',
                'expansion',
                'console_username',
                'console_port',
                'emulator',
                'realm_port',
                'override_port_world',
                'override_username_world',
                'override_hostname_world',
                'override_port_char',
                'override_username_char',
                'override_hostname_char',
            ])
            ->where('id', $id)
            ->limit(1)
            ->get()
            ->getRowArray();
        if (!is_array($realm)) {
            return null;
        }

        return [
            'realm_name' => (string) ($realm['realmName'] ?? ''),
            'hostname' => (string) ($realm['hostname'] ?? ''),
            'char_hostname' => (string) ($realm['override_hostname_char'] ?: $realm['hostname'] ?? ''),
            'char_username' => $this->credentials->decryptField($realm, $id, 'override_username_char', 'username'),
            'char_port' => (string) ($realm['override_port_char'] ?: '3306'),
            'char_database' => (string) ($realm['char_database'] ?? ''),
            'world_hostname' => (string) ($realm['override_hostname_world'] ?: $realm['hostname'] ?? ''),
            'world_username' => $this->credentials->decryptField($realm, $id, 'override_username_world', 'username'),
            'world_port' => (string) ($realm['override_port_world'] ?: '3306'),
            'world_database' => (string) ($realm['world_database'] ?? ''),
            'cap' => (string) ($realm['cap'] ?? ''),
            'expansion' => (string) ($realm['expansion'] ?? '2'),
            'console_username' => $this->credentials->decryptField($realm, $id, 'console_username'),
            'console_port' => (string) ($realm['console_port'] ?? ''),
            'emulator' => (string) ($realm['emulator'] ?? ''),
            'realm_port' => (string) ($realm['realm_port'] ?? ''),
        ];
    }

    /** @param array<string, string> $input */
    public function create(array $input): void
    {
        $this->database->transStart();
        $this->database->table('realms')->insert($this->values($input));
        $id = (int) $this->database->insertID();
        if ($id <= 0) {
            $this->database->transRollback();

            throw new RuntimeException('The realm ID could not be created.');
        }
        $this->database->table('realms')->where('id', $id)->update($this->encryptedValues($id, $input, true));
        $this->database->transComplete();
        if (!$this->database->transStatus()) {
            throw new RuntimeException('The encrypted realm configuration could not be saved.');
        }
        $this->cache->clean();
    }

    /** @param array<string, string> $input */
    public function update(int $id, array $input): bool
    {
        $values = $this->values($input) + $this->encryptedValues($id, $input, false);

        $updated = $this->database->table('realms')->where('id', $id)->update($values);
        if ($updated) {
            $this->cache->clean();
        }

        return $updated;
    }

    public function delete(int $id): bool
    {
        $deleted = $this->database->table('realms')->where('id', $id)->delete();
        if ($deleted) {
            $this->cache->clean();
        }

        return $deleted;
    }

    /** @param array<string, string> $input
     *  @return array<string, int|string|null>
     */
    private function values(array $input): array
    {
        $values = [
            'realmName' => $input['realm_name'],
            'hostname' => $input['hostname'],
            'char_database' => $input['char_database'],
            'world_database' => $input['world_database'],
            'cap' => (int) $input['cap'],
            'expansion' => (int) $input['expansion'],
            'console_port' => $this->nullableInt($input['console_port']),
            'emulator' => $input['emulator'],
            'realm_port' => (int) $input['realm_port'],
            'override_port_world' => (int) $input['world_port'],
            'override_hostname_world' => $input['world_hostname'],
            'override_port_char' => (int) $input['char_port'],
            'override_hostname_char' => $input['char_hostname'],
        ];
        return $values;
    }

    /** @param array<string, string> $input
     *  @return array<string, string|null>
     */
    private function encryptedValues(int $id, array $input, bool $creating): array
    {
        $values = [];
        $fields = [
            'password' => 'char_password',
            'override_password_char' => 'char_password',
            'override_password_world' => 'world_password',
            'console_password' => 'console_password',
        ];
        foreach ($fields as $column => $field) {
            if ($creating || $input[$field] !== '') {
                $values[$column] = $input[$field] === ''
                    ? null
                    : $this->credentials->encrypt($input[$field], $id, $column);
            }
        }
        foreach ([
            'username' => 'char_username',
            'override_username_char' => 'char_username',
            'override_username_world' => 'world_username',
            'console_username' => 'console_username',
        ] as $column => $field) {
            $values[$column] = $input[$field] === ''
                ? null
                : $this->credentials->encrypt($input[$field], $id, $column);
        }

        return $values;
    }

    private function nullable(string $value): ?string
    {
        return $value === '' ? null : $value;
    }

    private function nullableInt(string $value): ?int
    {
        return $value === '' ? null : (int) $value;
    }
}
