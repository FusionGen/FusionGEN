<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class CreateSecurityNotificationThrottles extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'realm_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'account_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'event' => ['type' => 'VARCHAR', 'constraint' => 40],
            'last_notified_at' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
        ]);
        $this->forge->addKey(['realm_id', 'account_id', 'event'], true);
        $this->forge->addKey('last_notified_at');
        $this->forge->createTable('fg_security_notification_throttles', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('fg_security_notification_throttles', true);
    }
}
