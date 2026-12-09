<?php

declare(strict_types=1);

use App\Database\Migrations\EncryptRealmUsernames;
use CodeIgniter\Database\BaseConnection;
use Config\Database;
use FusionGen\Installation\InstallerRealmRepository;
use FusionGen\Realms\RealmCharacterDatabase;
use FusionGen\Realms\RealmConfigurationRepository;
use FusionGen\Realms\RealmConsoleClient;
use FusionGen\Realms\RealmCredentialCipher;
use FusionGen\Realms\RealmDatabaseEndpointGuard;
use FusionGen\Realms\RealmDescriptor;
use FusionGen\Realms\RealmWorldDatabase;
use Modules\Admin\Services\DatabaseBackupCatalog;

/** Called only inside the disposable fresh-install fixture, never against an operator database. */
function testRealmUsernameEncryption(BaseConnection $db, array $connection, string $database): void
{
    require_once APPPATH . 'Database/Migrations/2026-12-09-000001_EncryptRealmUsernames.php';
    require_once ROOTPATH . 'modules/admin/Services/DatabaseBackupCatalog.php';
    $check = static function (bool $ok, string $message): void {
        if (!$ok) {
            throw new RuntimeException($message);
        }
    };
    $keyBefore = hash_file('sha256', APPPATH . 'Config/connections.php');
    $cipher = new RealmCredentialCipher(service('encrypter'));
    $forge = Database::forge($db);
    $fields = ['username', 'console_username', 'override_username_char', 'override_username_world'];
    foreach ($fields as $field) {
        $forge->modifyColumn('realms', [$field => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true]]);
    }
    $longUsername = str_repeat('u', 128);
    $db->table('realms')->insert([
        'realmName' => 'Username migration fixture', 'emulator' => 'azerothcore',
        'username' => $longUsername, 'console_username' => 'fixture-console',
        'override_username_char' => 'fixture-char', 'override_username_world' => 'fixture-world',
    ]);
    $legacyId = (int) $db->insertID();
    $db->table('realms')->insert(['realmName' => 'Empty optional fixture', 'emulator' => 'azerothcore',
        'username' => 'fallback-user', 'console_username' => null,
        'override_username_char' => '', 'override_username_world' => null]);
    $fallbackId = (int) $db->insertID();
    $batch = [];
    for ($i = 0; $i < 501; $i++) {
        $batch[] = ['realmName' => 'Batch fixture', 'emulator' => 'azerothcore', 'username' => 'batch-user'];
    }
    $db->table('realms')->insertBatch($batch);
    $migration = new EncryptRealmUsernames($forge, $cipher);
    $migration->up();
    $stored = $db->table('realms')->where('id', $legacyId)->get()->getRowArray();
    foreach (array_combine($fields, [$longUsername, 'fixture-console', 'fixture-char', 'fixture-world']) as $field => $plain) {
        $check($cipher->isEncrypted($stored[$field]) && $cipher->decrypt($stored[$field], $legacyId, $field) === $plain,
            'Existing username was not encrypted with its field/realm context.');
    }
    $check(strlen($stored['username']) > 255, 'Migration fixture did not exercise TEXT storage.');
    foreach ($db->table('realms')->select('id, username')->get()->getResultArray() as $row) {
        $check($cipher->isEncrypted($row['username']), 'Migration skipped a username after its first batch.');
        $cipher->decrypt($row['username'], (int) $row['id'], 'username');
    }
    $snapshot = $db->table('realms')->orderBy('id')->get()->getResultArray();
    $migration->up();
    $migration->down();
    $check($snapshot === $db->table('realms')->orderBy('id')->get()->getResultArray(),
        'Repeated username migration or rollback changed encrypted values.');
    $check($keyBefore === hash_file('sha256', APPPATH . 'Config/connections.php'), 'Username migration rotated the installation key.');

    $repository = new RealmConfigurationRepository($db, $cipher, service('cache'));
    $edit = $repository->find($legacyId);
    $check($edit['char_username'] === 'fixture-char' && $edit['world_username'] === 'fixture-world'
        && $edit['console_username'] === 'fixture-console', 'Realm edit form did not receive decrypted usernames.');
    $fallback = $repository->find($fallbackId);
    $check($fallback['char_username'] === 'fallback-user' && $fallback['world_username'] === 'fallback-user'
        && $fallback['console_username'] === '', 'Empty username overrides did not retain base-field fallback.');

    $input = [
        'realm_name' => 'Runtime connection fixture', 'hostname' => $connection['hostname'],
        'char_hostname' => $connection['hostname'], 'world_hostname' => $connection['hostname'],
        'char_username' => $connection['username'], 'world_username' => $connection['username'],
        'char_password' => $connection['password'], 'world_password' => $connection['password'],
        'char_port' => (string) ($connection['port'] ?? 3306), 'world_port' => (string) ($connection['port'] ?? 3306),
        'char_database' => $database, 'world_database' => $database, 'cap' => '100', 'expansion' => '2',
        'console_username' => 'fixture-console', 'console_password' => 'fixture-console-secret',
        'console_port' => '7878', 'realm_port' => '8085', 'emulator' => 'azerothcore',
    ];
    $repository->create($input);
    $saved = $db->table('realms')->where('realmName', $input['realm_name'])->orderBy('id', 'DESC')->get()->getRowArray();
    $realmId = (int) $saved['id'];
    foreach ($fields as $field) {
        $check($cipher->isEncrypted($saved[$field]), 'Realm creation stored a plaintext username.');
    }
    $realm = new RealmDescriptor($realmId, 'Runtime fixture', 'azerothcore', 2);
    $endpoints = new RealmDatabaseEndpointGuard();
    foreach ([new RealmCharacterDatabase($db, $cipher, $endpoints, service('cache')),
        new RealmWorldDatabase($db, $cipher, $endpoints, service('cache'))] as $reader) {
        $link = $reader->connection($realm);
        $check((int) $link->query('SELECT 1 AS ok')->getRow()->ok === 1, 'Encrypted username connection failed.');
        $link->close();
    }

    $client = (new ReflectionClass(RealmConsoleClient::class))->newInstanceWithoutConstructor();
    (new ReflectionProperty($client, 'cms'))->setValue($client, $db);
    (new ReflectionProperty($client, 'credentials'))->setValue($client, $cipher);
    $console = (new ReflectionMethod($client, 'configuration'))->invoke($client, $realm);
    $check($console['username'] === 'fixture-console' && $console['password'] === 'fixture-console-secret',
        'Console credentials were not decrypted before transport.');

    $calls = 0;
    $catalog = new DatabaseBackupCatalog([], [], [$saved], static function (string $value, int $id, string $field) use ($cipher, &$calls): string {
        $calls++;
        return $cipher->decrypt($value, $id, $field);
    });
    $check($calls === 0, 'Backup target listing decrypted credentials.');
    $target = $catalog->configuration($catalog->all()[0]['id']);
    $check($calls === 2 && $target['username'] === $connection['username'] && $target['password'] === $connection['password'],
        'Backup target did not lazily decrypt its username and password.');

    $oldPassword = $saved['override_password_char'];
    $changed = array_replace($input, ['char_username' => 'edited-char', 'world_username' => 'edited-world',
        'console_username' => '', 'char_password' => '', 'world_password' => '', 'console_password' => '']);
    $repository->update($realmId, $changed);
    $edit = $repository->find($realmId);
    $updated = $db->table('realms')->where('id', $realmId)->get()->getRowArray();
    $check($edit['char_username'] === 'edited-char' && $edit['world_username'] === 'edited-world'
        && $edit['console_username'] === '' && $updated['override_password_char'] === $oldPassword,
        'Editing usernames changed a retained password or failed to clear an optional username.');
    foreach (['username', 'override_username_char', 'override_username_world'] as $field) {
        $check($cipher->isEncrypted($updated[$field]), 'Realm edit stored a plaintext username.');
    }

    (new InstallerRealmRepository($db, $cipher))->add($input);
    $installed = $db->table('realms')->where('realmName', $input['realm_name'])->orderBy('id', 'DESC')->get()->getRowArray();
    foreach ($fields as $field) {
        $check($cipher->isEncrypted($installed[$field]), 'Installer stored a plaintext realm username.');
    }

    $db->table('realms')->where('id', $legacyId)->update(['override_username_char' => $stored['username']]);
    try {
        $migration->up();
        throw new LogicException('Migration accepted ciphertext moved to another field.');
    } catch (RuntimeException) {
    }
    $db->table('realms')->where('id', $legacyId)->update(['override_username_char' => $stored['override_username_char']]);
    echo "Realm username database integration passed: migration batches/idempotency, long values, context binding, installer, ACP edits, live local DB connections, console configuration and lazy backups.\n";
}
