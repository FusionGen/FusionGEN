<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use FusionGen\Installation\ConnectionConfigurationWriter;
use FusionGen\Realms\RealmCredentialCipher;
use RuntimeException;

/** Encrypts every persisted realm secret without retaining plaintext fallback support. */
final class EncryptRealmCredentials extends Migration
{
    public function __construct(?\CodeIgniter\Database\Forge $forge = null, private readonly ?RealmCredentialCipher $upgradeCipher = null)
    {
        parent::__construct($forge);
    }

    private const FIELDS = [
        'password',
        'console_password',
        'override_password_world',
        'override_password_char',
    ];

    public function up(): void
    {
        if (!$this->db->tableExists('realms')) {
            return;
        }

        if ($this->upgradeCipher === null) {
            (new ConnectionConfigurationWriter(
            APPPATH . 'Config' . DIRECTORY_SEPARATOR . 'connections.php',
            ))->ensureEncryptionKey();
        }

        foreach (self::FIELDS as $field) {
            $this->forge->modifyColumn('realms', [
                $field => ['type' => 'TEXT', 'null' => true],
            ]);
        }
        if ($this->db->fieldExists('console_tls', 'realms')) {
            $this->forge->dropColumn('realms', 'console_tls');
        }

        $cipher = $this->upgradeCipher ?? new RealmCredentialCipher(service('encrypter'));
        foreach ($this->db->table('realms')->select('id, ' . implode(', ', self::FIELDS))->get()->getResultArray() as $row) {
            $realmId = (int) ($row['id'] ?? 0);
            if ($realmId <= 0) {
                throw new RuntimeException('A realm row has an invalid ID.');
            }

            $encrypted = [];
            foreach (self::FIELDS as $field) {
                $value = is_string($row[$field] ?? null) ? $row[$field] : '';
                if ($value !== '' && !$cipher->isEncrypted($value)) {
                    $encrypted[$field] = $cipher->encrypt($value, $realmId, $field);
                }
            }
            if ($encrypted !== []) {
                $this->db->table('realms')->where('id', $realmId)->update($encrypted);
            }
        }
    }

    public function down(): void
    {
        // Secrets are deliberately never restored to plaintext during rollback.
    }
}
