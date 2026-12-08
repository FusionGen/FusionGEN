<?php

declare(strict_types=1);

namespace Modules\Example\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Demonstrates a module-owned CMS table with an explicit uninstall path. */
final class CreateExampleEntries extends Migration
{
    public function up(): void
    {
        if ($this->db->tableExists('fg_example_entries')) {
            return;
        }

        $this->forge->addField([
            'id' => [
                'type' => 'BIGINT',
                'constraint' => 20,
                'unsigned' => true,
                'auto_increment' => true,
            ],
            'title' => [
                'type' => 'VARCHAR',
                'constraint' => 120,
            ],
            'created_at' => [
                'type' => 'DATETIME',
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('fg_example_entries', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('fg_example_entries', true);
    }
}
