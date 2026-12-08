<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class CreateAccountDeviceSessions extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'session_hash' => ['type' => 'CHAR', 'constraint' => 64],
            'realm_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'account_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'security_version' => [
                'type' => 'BIGINT',
                'constraint' => 20,
                'unsigned' => true,
                'default' => 0,
            ],
            'remember_selector_hash' => [
                'type' => 'CHAR',
                'constraint' => 64,
                'null' => true,
            ],
            'user_agent' => ['type' => 'VARCHAR', 'constraint' => 255],
            'ip_address' => ['type' => 'VARBINARY', 'constraint' => 16, 'null' => true],
            'created_at' => ['type' => 'DATETIME'],
            'last_seen_at' => ['type' => 'DATETIME'],
            'expires_at' => ['type' => 'DATETIME'],
            'revoked_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('session_hash', true);
        $this->forge->addKey(['realm_id', 'account_id', 'revoked_at']);
        $this->forge->addKey('remember_selector_hash');
        $this->forge->addKey('expires_at');
        $this->forge->createTable('fg_account_sessions', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('fg_account_sessions', true);
    }
}
