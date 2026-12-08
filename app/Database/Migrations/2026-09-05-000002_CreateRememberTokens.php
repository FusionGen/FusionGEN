<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class CreateRememberTokens extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'selector_hash' => [
                'type' => 'CHAR',
                'constraint' => 64,
            ],
            'validator_hash' => [
                'type' => 'CHAR',
                'constraint' => 64,
            ],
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
            'expires_at' => ['type' => 'DATETIME'],
            'created_at' => ['type' => 'DATETIME'],
            'last_used_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('selector_hash', true);
        $this->forge->addKey(['realm_id', 'account_id']);
        $this->forge->addKey('expires_at');
        $this->forge->createTable('fg_remember_tokens', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('fg_remember_tokens', true);
    }
}
