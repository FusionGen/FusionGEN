<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class CreateSecurityEmailPreferences extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'realm_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'account_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'disabled_events' => ['type' => 'TEXT'],
        ]);
        $this->forge->addKey(['realm_id', 'account_id'], true);
        $this->forge->createTable('fg_security_email_preferences', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('fg_security_email_preferences', true);
    }
}
