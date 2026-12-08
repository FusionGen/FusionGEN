<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class CreateMailQueue extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => [
                'type' => 'BIGINT',
                'constraint' => 20,
                'unsigned' => true,
                'auto_increment' => true,
            ],
            'type' => ['type' => 'VARCHAR', 'constraint' => 64],
            'payload' => ['type' => 'MEDIUMTEXT'],
            'attempts' => [
                'type' => 'TINYINT',
                'constraint' => 3,
                'unsigned' => true,
                'default' => 0,
            ],
            'available_at' => ['type' => 'DATETIME'],
            'lease_token' => ['type' => 'CHAR', 'constraint' => 64, 'null' => true],
            'lease_expires_at' => ['type' => 'DATETIME', 'null' => true],
            'created_at' => ['type' => 'DATETIME'],
            'failed_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['failed_at', 'available_at', 'lease_expires_at']);
        $this->forge->addKey('lease_token');
        $this->forge->createTable('fg_mail_queue', true);

        // Legacy security notifications contained plaintext personal data.
        // They are transient delivery jobs, so they must not survive unencrypted.
        $this->forge->dropTable('fg_security_notifications', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('fg_mail_queue', true);
    }
}
