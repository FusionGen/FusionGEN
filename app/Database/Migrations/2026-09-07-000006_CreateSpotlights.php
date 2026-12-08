<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use FusionGen\Localization\JsonTranslations;
use RuntimeException;

/** Adds ordered multilingual entries for the native spotlight sidebox. */
final class CreateSpotlights extends Migration
{
    public function up(): void
    {
        if ($this->db->tableExists('sideboxes_spotlight')) {
            $this->upgradeExistingTable();

            return;
        }

        $this->forge->addField([
            'id' => [
                'type' => 'INT',
                'constraint' => 10,
                'auto_increment' => true,
            ],
            'image' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'title' => ['type' => 'TEXT', 'null' => true],
            'contents' => ['type' => 'TEXT', 'null' => true],
            'order' => ['type' => 'INT', 'constraint' => 10, 'default' => 0],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['order', 'id'], false, false, 'fg_spotlight_order');
        $this->forge->createTable('sideboxes_spotlight', true, [
            'ENGINE' => 'InnoDB',
            'DEFAULT CHARACTER SET' => 'utf8mb4',
            'COLLATE' => 'utf8mb4_unicode_ci',
        ]);
    }

    public function down(): void
    {
        // Operator-created spotlight content is retained on rollback.
    }

    private function upgradeExistingTable(): void
    {
        if (!$this->forge->modifyColumn('sideboxes_spotlight', [
            'title' => ['type' => 'TEXT', 'null' => true],
            'contents' => ['type' => 'TEXT', 'null' => true],
        ])) {
            throw new RuntimeException('Existing spotlight translation columns could not be expanded.');
        }

        $result = $this->db->table('sideboxes_spotlight')->select('*')->get();
        if ($result === false) {
            throw new RuntimeException('Existing spotlights could not be inspected.');
        }
        foreach ($result->getResultArray() as $row) {
            $id = (int) ($row['id'] ?? 0);
            if ($id <= 0) {
                continue;
            }
            $updated = $this->db->table('sideboxes_spotlight')
                ->where('id', $id)
                ->update([
                    'title' => JsonTranslations::normalize((string) ($row['title'] ?? '')),
                    'contents' => JsonTranslations::normalize((string) ($row['contents'] ?? '')),
                ]);
            if (!$updated) {
                throw new RuntimeException('Existing spotlight translations could not be normalized.');
            }
        }

        if (!$this->hasIndex('fg_spotlight_order')) {
            $this->forge->addKey(['order', 'id'], false, false, 'fg_spotlight_order');
            if (!$this->forge->processIndexes('sideboxes_spotlight')) {
                throw new RuntimeException('Spotlight ordering index could not be created.');
            }
        }
    }

    private function hasIndex(string $name): bool
    {
        foreach ($this->db->getIndexData('sideboxes_spotlight') as $key => $index) {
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
