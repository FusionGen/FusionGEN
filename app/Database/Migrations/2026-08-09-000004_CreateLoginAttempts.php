<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class CreateLoginAttempts extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'ip_hash' => ['type' => 'CHAR', 'constraint' => 64],
            'attempts' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'blocked_until' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME'],
            'updated_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('ip_hash', true);
        $this->forge->addKey('blocked_until');
        $this->forge->createTable('fg_login_attempts', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('fg_login_attempts', true);
    }
}
