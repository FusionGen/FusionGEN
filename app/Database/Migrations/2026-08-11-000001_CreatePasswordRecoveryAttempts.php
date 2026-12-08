<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class CreatePasswordRecoveryAttempts extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'ip_hash' => ['type' => 'CHAR', 'constraint' => 64],
            'attempts' => ['type' => 'SMALLINT', 'unsigned' => true],
            'expires_at' => ['type' => 'INT', 'unsigned' => true],
        ]);
        $this->forge->addKey('ip_hash', true);
        $this->forge->addKey('expires_at');
        $this->forge->createTable('password_recovery_attempts', true);

        $this->forge->addKey('recoverykey', false, false, 'fg_recovery_key');
        $this->forge->addKey(['ip', 'time'], false, false, 'fg_recovery_ip_time');
        $this->forge->processIndexes('password_recovery_key');
    }

    public function down(): void
    {
        $this->forge->dropTable('password_recovery_attempts', true);
        $this->forge->dropKey('password_recovery_key', 'fg_recovery_key');
        $this->forge->dropKey('password_recovery_key', 'fg_recovery_ip_time');
    }
}
