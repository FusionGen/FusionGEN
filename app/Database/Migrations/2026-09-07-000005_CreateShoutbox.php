<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Adds the bounded public shout stream used by the native shoutbox sidebox. */
final class CreateShoutbox extends Migration
{
    public function up(): void
    {
        if ($this->db->tableExists('shouts')) {
            return;
        }

        $this->forge->addField([
            'id' => [
                'type' => 'INT',
                'constraint' => 10,
                'auto_increment' => true,
            ],
            'author' => ['type' => 'INT', 'constraint' => 10],
            'content' => ['type' => 'VARCHAR', 'constraint' => 255],
            'date' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'is_gm' => ['type' => 'BOOLEAN', 'default' => false],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['author', 'date'], false, false, 'fg_shouts_author_date');
        if ($this->db->tableExists('account_data')) {
            $this->forge->addForeignKey(
                'author',
                'account_data',
                'id',
                'CASCADE',
                'CASCADE',
                'fg_shouts_author',
            );
        }
        $this->forge->createTable('shouts', true, [
            'ENGINE' => 'InnoDB',
            'DEFAULT CHARACTER SET' => 'utf8mb4',
            'COLLATE' => 'utf8mb4_unicode_ci',
        ]);
    }

    public function down(): void
    {
        // Public posts are retained to keep rollbacks non-destructive.
    }
}
