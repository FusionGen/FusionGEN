<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class CreateAccountSecurityVersions extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'realm_id' => [
                'type' => 'INT',
                'constraint' => 10,
                'unsigned' => true,
            ],
            'account_id' => [
                'type' => 'BIGINT',
                'constraint' => 20,
                'unsigned' => true,
            ],
            'security_version' => [
                'type' => 'BIGINT',
                'constraint' => 20,
                'unsigned' => true,
                'default' => 0,
            ],
            'updated_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey(['realm_id', 'account_id'], true);
        $this->forge->createTable('fg_account_security', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('fg_account_security', true);
    }
}
