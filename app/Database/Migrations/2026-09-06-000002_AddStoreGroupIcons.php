<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Adds allowlisted visual icons to Store catalogue groups. */
final class AddStoreGroupIcons extends Migration
{
    public function up(): void
    {
        if (!$this->db->tableExists('store_groups') || $this->db->fieldExists('icon', 'store_groups')) {
            return;
        }

        $this->forge->addColumn('store_groups', [
            'icon' => [
                'type' => 'VARCHAR',
                'constraint' => 64,
                'null' => false,
                'default' => '',
                'after' => 'title',
            ],
        ]);
    }

    public function down(): void
    {
        if ($this->db->tableExists('store_groups') && $this->db->fieldExists('icon', 'store_groups')) {
            $this->forge->dropColumn('store_groups', 'icon');
        }
    }
}
