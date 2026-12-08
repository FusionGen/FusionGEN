<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use FusionGen\Localization\JsonTranslations;
use RuntimeException;

/** Adds locale-keyed content without discarding the imported source text. */
final class LocalizeCommunityContent extends Migration
{
    public function up(): void
    {
        $this->addTranslations('changelog_type', 'id', ['name_i18n' => 'typeName']);
        $this->addTranslations('changelog', 'change_id', ['message_i18n' => 'changelog']);
    }

    public function down(): void
    {
        // Keep translated content on rollback.
    }

    /** @param array<string, string> $fields Translation column => source column. */
    private function addTranslations(string $table, string $primaryKey, array $fields): void
    {
        if (!$this->db->tableExists($table) || !$this->db->fieldExists($primaryKey, $table)) {
            return;
        }

        $columns = [];
        foreach ($fields as $translation => $source) {
            if ($this->db->fieldExists($source, $table) && !$this->db->fieldExists($translation, $table)) {
                $columns[$translation] = ['type' => 'LONGTEXT', 'null' => true];
            }
        }
        if ($columns !== [] && !$this->forge->addColumn($table, $columns)) {
            throw new RuntimeException('Community translation columns could not be created.');
        }

        $available = array_filter(
            $fields,
            fn (string $source, string $translation): bool => $this->db->fieldExists($source, $table)
                && $this->db->fieldExists($translation, $table),
            ARRAY_FILTER_USE_BOTH,
        );
        if ($available === []) {
            return;
        }

        $cursor = 0;
        do {
            $rows = $this->db->table($table)
                ->select([$primaryKey, ...array_keys($available), ...array_values($available)])
                ->where($primaryKey . ' >', $cursor)
                ->orderBy($primaryKey, 'ASC')
                ->limit(500)
                ->get()
                ->getResultArray();
            foreach ($rows as $row) {
                $cursor = (int) $row[$primaryKey];
                $update = [];
                foreach ($available as $translation => $source) {
                    if ($row[$translation] === null) {
                        $update[$translation] = JsonTranslations::normalize((string) ($row[$source] ?? ''));
                    }
                }
                if ($update !== [] && !$this->db->table($table)
                    ->where($primaryKey, $cursor)
                    ->update($update)
                ) {
                    throw new RuntimeException('Community translations could not be initialized.');
                }
            }
        } while (count($rows) === 500);
    }
}
