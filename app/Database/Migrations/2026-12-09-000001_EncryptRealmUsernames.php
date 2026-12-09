<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Forge;
use CodeIgniter\Database\Migration;
use FusionGen\Installation\ConnectionConfigurationWriter;
use FusionGen\Realms\RealmCredentialCipher;
use RuntimeException;

/** Extends realm credential encryption to every persisted database/console username. */
final class EncryptRealmUsernames extends Migration
{
    private const FIELDS = [
        'username',
        'console_username',
        'override_username_char',
        'override_username_world',
    ];

    public function __construct(?Forge $forge = null, private readonly ?RealmCredentialCipher $upgradeCipher = null)
    {
        parent::__construct($forge);
    }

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
        $cipher = $this->upgradeCipher ?? new RealmCredentialCipher(service('encrypter'));

        // Ciphertext plus its authenticated context exceeds the previous VARCHAR limit.
        foreach (self::FIELDS as $field) {
            $definition = [$field => ['type' => 'TEXT', 'null' => true]];
            if ($this->db->fieldExists($field, 'realms')) {
                $this->forge->modifyColumn('realms', $definition);
            } else {
                $this->forge->addColumn('realms', $definition);
            }
        }

        $lastId = null;
        do {
            $query = $this->db->table('realms')->select('id, ' . implode(', ', self::FIELDS));
            if ($lastId !== null) {
                $query->where('id >', $lastId);
            }
            $rows = $query->orderBy('id', 'ASC')->limit(500)->get()->getResultArray();
            foreach ($rows as $row) {
                $realmId = (int) $row['id'];
                if ($realmId <= 0) {
                    throw new RuntimeException('A realm row has an invalid ID.');
                }
                $encrypted = [];
                foreach (self::FIELDS as $field) {
                    $value = $row[$field] ?? null;
                    if ($value === null || $value === '') {
                        continue;
                    }
                    if ($cipher->isEncrypted($value)) {
                        // Validate existing ciphertext; never double-encrypt or silently accept tampering.
                        $cipher->decrypt($value, $realmId, $field);
                    } else {
                        $encrypted[$field] = $cipher->encrypt($value, $realmId, $field);
                    }
                }
                if ($encrypted !== [] && !$this->db->table('realms')->where('id', $realmId)->update($encrypted)) {
                    throw new RuntimeException('Realm username encryption failed.');
                }
                $lastId = $realmId;
            }
        } while (count($rows) === 500);
    }

    public function down(): void
    {
        // Never expose credentials or truncate ciphertext when rolling back migrations.
    }
}
