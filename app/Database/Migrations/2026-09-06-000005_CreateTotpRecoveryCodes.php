<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class CreateTotpRecoveryCodes extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'realm_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'account_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'code_hash' => ['type' => 'CHAR', 'constraint' => 64],
            'created_at' => ['type' => 'DATETIME'],
            'used_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey(['realm_id', 'account_id', 'code_hash'], true);
        $this->forge->addKey(['realm_id', 'account_id', 'used_at']);
        $this->forge->createTable('fg_totp_recovery_codes', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('fg_totp_recovery_codes', true);
    }
}
