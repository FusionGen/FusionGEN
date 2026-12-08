<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class CreateAdminPinSecurity extends Migration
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
            'pin_hash' => [
                'type' => 'VARCHAR',
                'constraint' => 255,
                'null' => true,
            ],
            'pin_version' => [
                'type' => 'BIGINT',
                'constraint' => 20,
                'unsigned' => true,
                'default' => 0,
            ],
            'created_at' => ['type' => 'DATETIME'],
            'updated_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey(['realm_id', 'account_id'], true);
        $this->forge->createTable('fg_admin_pins', true);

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
            'ip_hash' => [
                'type' => 'CHAR',
                'constraint' => 64,
            ],
            'attempts' => [
                'type' => 'INT',
                'constraint' => 10,
                'unsigned' => true,
                'default' => 0,
            ],
            'locked_until' => [
                'type' => 'BIGINT',
                'constraint' => 20,
                'unsigned' => true,
                'null' => true,
            ],
            'updated_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey(['realm_id', 'account_id', 'ip_hash'], true);
        $this->forge->addKey('locked_until');
        $this->forge->createTable('fg_admin_pin_attempts', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('fg_admin_pin_attempts', true);
        $this->forge->dropTable('fg_admin_pins', true);
    }
}
