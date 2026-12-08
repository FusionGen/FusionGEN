<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

/** Adds an explicit lifecycle so several polls can be active concurrently. */
final class EnableConcurrentPolls extends Migration
{
    private const TABLE = 'sideboxes_poll_questions';

    public function up(): void
    {
        if (!$this->db->tableExists(self::TABLE)) {
            return;
        }

        $legacySchema = !$this->db->fieldExists('status', self::TABLE);
        if ($legacySchema && !$this->forge->addColumn(self::TABLE, [
            'status' => [
                'type' => 'VARCHAR',
                'constraint' => 16,
                'default' => 'closed',
                'null' => false,
                'after' => 'question',
            ],
        ])) {
            throw new RuntimeException('Poll status column could not be created.');
        }
        if ($legacySchema) {
            $latest = $this->db->table(self::TABLE)
                ->select('*')
                ->orderBy('questionid', 'DESC')
                ->limit(1)
                ->get();
            if ($latest === false) {
                throw new RuntimeException('Existing polls could not be inspected.');
            }
            $row = $latest->getRowArray();
            if (is_array($row) && (int) ($row['questionid'] ?? 0) > 0) {
                if (!$this->db->table(self::TABLE)
                    ->where('questionid', (int) $row['questionid'])
                    ->update(['status' => 'active'])) {
                    throw new RuntimeException('Existing active poll could not be retained.');
                }
            }
        }
        if (
            !$this->db->fieldExists('starts_at', self::TABLE)
            && !$this->forge->addColumn(self::TABLE, [
                'starts_at' => [
                    'type' => 'INT',
                    'null' => true,
                    'after' => 'status',
                ],
            ])
        ) {
            throw new RuntimeException('Poll start column could not be created.');
        }
        if (
            !$this->db->fieldExists('ends_at', self::TABLE)
            && !$this->forge->addColumn(self::TABLE, [
                'ends_at' => [
                    'type' => 'INT',
                    'null' => true,
                    'after' => 'starts_at',
                ],
            ])
        ) {
            throw new RuntimeException('Poll end column could not be created.');
        }

        if (!$this->hasIndex('fg_poll_active_schedule')) {
            $this->forge->addKey(
                ['status', 'starts_at', 'ends_at', 'questionid'],
                false,
                false,
                'fg_poll_active_schedule',
            );
            if (!$this->forge->processIndexes(self::TABLE)) {
                throw new RuntimeException('Poll lifecycle index could not be created.');
            }
        }
    }

    public function down(): void
    {
        if (!$this->db->tableExists(self::TABLE)) {
            return;
        }
        if ($this->hasIndex('fg_poll_active_schedule')) {
            $this->forge->dropKey(self::TABLE, 'fg_poll_active_schedule');
        }
        foreach (['ends_at', 'starts_at', 'status'] as $column) {
            if ($this->db->fieldExists($column, self::TABLE)) {
                $this->forge->dropColumn(self::TABLE, $column);
            }
        }
    }

    private function hasIndex(string $name): bool
    {
        foreach ($this->db->getIndexData(self::TABLE) as $key => $index) {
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
