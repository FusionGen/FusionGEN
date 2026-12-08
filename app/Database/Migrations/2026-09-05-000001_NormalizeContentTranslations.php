<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use FusionGen\Localization\JsonTranslations;

/** Converts operator-authored CMS content to canonical locale-keyed JSON documents. */
final class NormalizeContentTranslations extends Migration
{
    public function up(): void
    {
        $this->normalize('menu', 'id', ['name']);
        $this->normalize('sideboxes', 'id', ['displayName']);
        $this->normalize('sideboxes_custom', 'sidebox_id', ['content']);
        $this->normalize('image_slider', 'id', ['header', 'body', 'footer']);

        if ($this->db->tableExists('store_groups')) {
            $this->forge->modifyColumn('store_groups', [
                'title' => ['type' => 'TEXT', 'null' => true],
            ]);
            $this->normalize('store_groups', 'id', ['title']);
        }
        if ($this->db->tableExists('store_items')) {
            $this->forge->modifyColumn('store_items', [
                'name' => ['type' => 'TEXT', 'null' => true],
                'description' => ['type' => 'TEXT', 'null' => true],
            ]);
            $this->normalize('store_items', 'id', ['name', 'description']);
        }

        if ($this->db->tableExists('teleport_locations')) {
            $this->forge->modifyColumn('teleport_locations', [
                'name' => [
                    'type' => 'TEXT',
                    'null' => false,
                ],
                'description' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
            ]);
            $this->normalize('teleport_locations', 'id', ['name', 'description']);
        }

        if ($this->db->tableExists('sideboxes_poll_questions')) {
            $this->forge->modifyColumn('sideboxes_poll_questions', [
                'question' => ['type' => 'TEXT', 'null' => false],
            ]);
            $this->normalize('sideboxes_poll_questions', 'questionid', ['question']);
        }
        if ($this->db->tableExists('sideboxes_poll_answers')) {
            $this->forge->modifyColumn('sideboxes_poll_answers', [
                'answer' => ['type' => 'TEXT', 'null' => false],
            ]);
            $this->normalize('sideboxes_poll_answers', 'answerid', ['answer']);
        }
    }

    public function down(): void
    {
        // Canonical JSON documents are intentionally retained.
    }

    /** @param list<string> $fields */
    private function normalize(string $table, string $primaryKey, array $fields): void
    {
        if (!$this->db->tableExists($table)) {
            return;
        }
        $fields = array_values(array_filter(
            $fields,
            fn (string $field): bool => $this->db->fieldExists($field, $table),
        ));
        if ($fields === [] || !$this->db->fieldExists($primaryKey, $table)) {
            return;
        }

        $rows = $this->db->table($table)
            ->select([$primaryKey, ...$fields])
            ->get()
            ->getResultArray();
        foreach ($rows as $row) {
            $update = [];
            foreach ($fields as $field) {
                $value = $row[$field] ?? null;
                if ($value === null) {
                    continue;
                }
                $update[$field] = JsonTranslations::normalize((string) $value);
            }
            if ($update !== []) {
                $this->db->table($table)
                    ->where($primaryKey, $row[$primaryKey])
                    ->update($update);
            }
        }
    }
}
