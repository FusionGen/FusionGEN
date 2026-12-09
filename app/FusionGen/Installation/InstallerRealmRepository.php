<?php

namespace FusionGen\Installation;

use CodeIgniter\Database\BaseConnection;
use FusionGen\Realms\RealmCredentialCipher;
use RuntimeException;

/** Native persistence for the existing multi-realm CMS configuration table. */
final class InstallerRealmRepository
{
    public function __construct(
        private readonly BaseConnection $database,
        private readonly RealmCredentialCipher $credentials,
    ) {
    }

    public function isAvailable(): bool
    {
        return $this->database->tableExists('realms');
    }

    /** @return list<array{id: int, name: string, emulator: string, expansion: int}> */
    public function all(): array
    {
        return array_map(static fn (array $realm): array => [
            'id' => (int) $realm['id'],
            'name' => (string) $realm['realmName'],
            'emulator' => (string) $realm['emulator'],
            'expansion' => (int) ($realm['expansion'] ?? 2),
        ], $this->database->table('realms')->select('id, realmName, emulator, expansion')->orderBy('id', 'ASC')->get()->getResultArray());
    }

    /** @param array<string, string|int> $realm */
    public function add(array $realm): void
    {
        $this->database->transStart();
        $this->database->table('realms')->insert([
            'hostname' => $realm['hostname'],
            'username' => null,
            'password' => null,
            'char_database' => $realm['char_database'],
            'world_database' => $realm['world_database'],
            'cap' => $realm['cap'],
            'expansion' => $realm['expansion'],
            'realmName' => $realm['realm_name'],
            'console_username' => null,
            'console_password' => null,
            'console_port' => $realm['console_port'] === '' ? null : $realm['console_port'],
            'emulator' => $realm['emulator'],
            'realm_port' => $realm['realm_port'],
            'override_port_world' => $realm['world_port'],
            'override_username_world' => null,
            'override_password_world' => null,
            'override_hostname_world' => $realm['world_hostname'],
            'override_port_char' => $realm['char_port'],
            'override_username_char' => null,
            'override_password_char' => null,
            'override_hostname_char' => $realm['char_hostname'],
        ]);
        $realmId = (int) $this->database->insertID();
        if ($realmId <= 0) {
            $this->database->transRollback();

            throw new RuntimeException('The realm ID could not be created.');
        }

        $encrypted = [
            'password' => $this->credentials->encrypt((string) $realm['char_password'], $realmId, 'password'),
            'override_password_char' => $this->credentials->encrypt(
                (string) $realm['char_password'],
                $realmId,
                'override_password_char',
            ),
            'override_password_world' => $this->credentials->encrypt(
                (string) $realm['world_password'],
                $realmId,
                'override_password_world',
            ),
        ];
        if ((string) $realm['console_password'] !== '') {
            $encrypted['console_password'] = $this->credentials->encrypt(
                (string) $realm['console_password'],
                $realmId,
                'console_password',
            );
        }
        foreach ([
            'username' => 'char_username',
            'override_username_char' => 'char_username',
            'override_username_world' => 'world_username',
            'console_username' => 'console_username',
        ] as $column => $field) {
            $encrypted[$column] = (string) $realm[$field] === ''
                ? null
                : $this->credentials->encrypt((string) $realm[$field], $realmId, $column);
        }
        $this->database->table('realms')->where('id', $realmId)->update($encrypted);
        $this->database->transComplete();
        if (!$this->database->transStatus()) {
            throw new RuntimeException('The encrypted realm configuration could not be saved.');
        }
    }
}
