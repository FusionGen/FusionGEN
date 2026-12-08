<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

/** Adds one optional parent level for Store categories and subcategories. */
final class AddStoreGroupHierarchy extends Migration
{
    private const INDEX = 'store_groups_parent_order';

    public function up(): void
    {
        if (!$this->db->tableExists('store_groups')) {
            return;
        }

        if (!$this->db->fieldExists('parent_id', 'store_groups')) {
            if (!$this->forge->addColumn('store_groups', [
                'parent_id' => [
                    'type' => 'INT',
                    'null' => true,
                    'default' => null,
                    'after' => 'id',
                ],
            ])) {
                throw new RuntimeException('The Store group parent column could not be created.');
            }
        }

        if (!$this->hasIndex(self::INDEX)) {
            $this->forge->addKey(
                ['parent_id', 'orderNumber'],
                false,
                false,
                self::INDEX,
            );
            if (!$this->forge->processIndexes('store_groups')) {
                throw new RuntimeException('The Store group hierarchy index could not be created.');
            }
        }
    }

    public function down(): void
    {
        // Hierarchy assignments are retained to avoid destructive data loss.
    }

    private function hasIndex(string $name): bool
    {
        foreach ($this->db->getIndexData('store_groups') as $key => $index) {
            $indexName = is_object($index) && isset($index->name)
                ? (string) $index->name
                : (string) $key;
            if (strcasecmp($indexName, $name) === 0) {
                return true;
            }
        }

        return false;
    }
}
