<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Durable webhook inbox used to prevent duplicate financial side effects. */
final class CreateDonationWebhookEvents extends Migration
{
    public function up(): void
    {
        if ($this->db->tableExists('donation_webhook_events')) {
            return;
        }
        $this->forge->addField([
            'id' => [
                'type' => 'BIGINT',
                'constraint' => 20,
                'unsigned' => true,
                'auto_increment' => true,
            ],
            'gateway' => ['type' => 'VARCHAR', 'constraint' => 32],
            'event_id' => ['type' => 'VARCHAR', 'constraint' => 128],
            'event_type' => ['type' => 'VARCHAR', 'constraint' => 100],
            'resource_id' => ['type' => 'VARCHAR', 'constraint' => 191],
            'payload_hash' => ['type' => 'CHAR', 'constraint' => 64],
            'payload' => ['type' => 'MEDIUMTEXT'],
            'status' => ['type' => 'VARCHAR', 'constraint' => 16],
            'attempts' => [
                'type' => 'INT',
                'constraint' => 10,
                'unsigned' => true,
                'default' => 1,
            ],
            'processing_token' => ['type' => 'CHAR', 'constraint' => 64, 'null' => true],
            'lease_expires_at' => ['type' => 'DATETIME', 'null' => true],
            'last_error' => ['type' => 'VARCHAR', 'constraint' => 1000, 'null' => true],
            'created_at' => ['type' => 'DATETIME'],
            'updated_at' => ['type' => 'DATETIME'],
            'processed_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(
            ['gateway', 'event_id'],
            false,
            true,
            'donation_webhook_gateway_event',
        );
        $this->forge->addKey(['status', 'lease_expires_at']);
        $this->forge->createTable('donation_webhook_events', true, [
            'ENGINE' => 'InnoDB',
            'DEFAULT CHARACTER SET' => 'utf8mb4',
            'COLLATE' => 'utf8mb4_unicode_ci',
        ]);
    }

    public function down(): void
    {
        // Verified payment evidence is financial audit data and is never deleted on rollback.
    }
}
