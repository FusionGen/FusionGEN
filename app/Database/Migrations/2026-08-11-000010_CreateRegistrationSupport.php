<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class CreateRegistrationSupport extends Migration
{
    public function up(): void
    {
        if (!$this->db->tableExists('fg_registration_attempts')) {
            $this->forge->addField([
                'ip_hash' => ['type' => 'CHAR', 'constraint' => 64],
                'attempts' => [
                    'type' => 'INT',
                    'constraint' => 10,
                    'unsigned' => true,
                    'default' => 0,
                ],
                'window_started' => [
                    'type' => 'INT',
                    'constraint' => 10,
                    'unsigned' => true,
                ],
                'blocked_until' => [
                    'type' => 'INT',
                    'constraint' => 10,
                    'unsigned' => true,
                    'null' => true,
                ],
                'updated_at' => ['type' => 'DATETIME'],
            ]);
            $this->forge->addKey('ip_hash', true);
            $this->forge->addKey('blocked_until');
            $this->forge->createTable('fg_registration_attempts', true);
        }

        if (!$this->db->tableExists('fg_pending_registrations')) {
            $this->forge->addField([
                'id' => [
                    'type' => 'BIGINT',
                    'constraint' => 20,
                    'unsigned' => true,
                    'auto_increment' => true,
                ],
                'token_hash' => ['type' => 'CHAR', 'constraint' => 64],
                'ip_hash' => ['type' => 'CHAR', 'constraint' => 64],
                'payload' => ['type' => 'TEXT'],
                'expires_at' => [
                    'type' => 'INT',
                    'constraint' => 10,
                    'unsigned' => true,
                ],
                'claimed_at' => [
                    'type' => 'INT',
                    'constraint' => 10,
                    'unsigned' => true,
                    'null' => true,
                ],
                'created_at' => ['type' => 'DATETIME'],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('token_hash');
            $this->forge->addKey('expires_at');
            $this->forge->addKey('ip_hash');
            $this->forge->createTable('fg_pending_registrations', true);
        }
    }

    public function down(): void
    {
        $this->forge->dropTable('fg_pending_registrations', true);
        $this->forge->dropTable('fg_registration_attempts', true);
    }
}
