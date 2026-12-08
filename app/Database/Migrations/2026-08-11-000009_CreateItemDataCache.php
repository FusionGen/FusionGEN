<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Adds realm expansion metadata and its CMS item cache. */
final class CreateItemDataCache extends Migration
{
    public function up(): void
    {
        if ($this->db->tableExists('realms') && !$this->db->fieldExists('expansion', 'realms')) {
            $this->forge->addColumn('realms', [
                'expansion' => [
                    'type' => 'TINYINT',
                    'constraint' => 3,
                    'unsigned' => true,
                    'default' => 2,
                    'after' => 'cap',
                ],
            ]);
        }

        if ($this->db->tableExists('item_template')) {
            return;
        }

        $this->forge->addField([
            'entry' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'expansion' => ['type' => 'TINYINT', 'constraint' => 3, 'unsigned' => true, 'default' => 255],
            'name' => ['type' => 'VARCHAR', 'constraint' => 255],
            'displayid' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 0],
            'icon' => ['type' => 'VARCHAR', 'constraint' => 255],
            'Quality' => ['type' => 'TINYINT', 'constraint' => 3, 'unsigned' => true, 'default' => 0],
            'class' => ['type' => 'TINYINT', 'constraint' => 3, 'unsigned' => true, 'default' => 0],
            'subclass' => ['type' => 'TINYINT', 'constraint' => 3, 'unsigned' => true, 'default' => 0],
            'ItemLevel' => ['type' => 'SMALLINT', 'constraint' => 5, 'unsigned' => true, 'default' => 0],
            'InventoryType' => ['type' => 'TINYINT', 'constraint' => 3, 'unsigned' => true, 'default' => 0],
            'stackable' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 1],
            'htmlTooltip' => ['type' => 'MEDIUMTEXT'],
        ]);
        $this->forge->addKey(['entry', 'expansion'], true);
        $this->forge->createTable('item_template', true, [
            'ENGINE' => 'InnoDB',
            'DEFAULT CHARACTER SET' => 'utf8mb4',
            'COLLATE' => 'utf8mb4_unicode_ci',
        ]);
    }

    public function down(): void
    {
        // Item cache and realm metadata are retained to avoid destructive rollbacks.
    }
}
