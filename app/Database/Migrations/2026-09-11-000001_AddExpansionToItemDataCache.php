<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Separates cached remote item data by client expansion. */
final class AddExpansionToItemDataCache extends Migration
{
    public function up(): void
    {
        if (!$this->db->tableExists('item_template')) {
            return;
        }

        if (!$this->db->fieldExists('expansion', 'item_template')) {
            $this->forge->addColumn('item_template', [
                'expansion' => [
                    'type' => 'TINYINT',
                    'constraint' => 3,
                    'unsigned' => true,
                    'default' => 255,
                    'after' => 'entry',
                ],
            ]);
        }

        $table = $this->db->escapeIdentifiers(
            $this->db->prefixTable('item_template'),
        );
        $primary = $this->db->getIndexData('item_template')['PRIMARY'] ?? null;
        $columns = is_object($primary) && is_array($primary->fields ?? null)
            ? array_values($primary->fields)
            : [];
        if ($columns === ['entry', 'expansion']) {
            return;
        }

        if ($columns !== []) {
            $this->db->query('ALTER TABLE ' . $table . ' DROP PRIMARY KEY');
        }
        $this->db->query(
            'ALTER TABLE ' . $table . ' ADD PRIMARY KEY (`entry`, `expansion`)',
        );
    }

    public function down(): void
    {
        // Expansion-separated cache rows are retained to avoid data loss.
    }
}
