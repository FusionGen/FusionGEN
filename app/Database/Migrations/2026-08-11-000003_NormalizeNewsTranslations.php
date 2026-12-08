<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Replaces fixed per-language article columns with extensible JSON translation documents. */
final class NormalizeNewsTranslations extends Migration
{
    private const LOCALES = ['en', 'de', 'es', 'fr', 'no', 'ro', 'se', 'ru', 'zh', 'ko'];

    public function up(): void
    {
        if (!$this->db->tableExists('articles')) {
            return;
        }
        $headlineFields = array_values(array_filter(
            array_map(static fn (string $locale): string => 'headline_' . $locale, self::LOCALES),
            fn (string $field): bool => $this->db->fieldExists($field, 'articles'),
        ));
        $contentFields = array_values(array_filter(
            array_map(static fn (string $locale): string => 'content_' . $locale, self::LOCALES),
            fn (string $field): bool => $this->db->fieldExists($field, 'articles'),
        ));
        if (!$this->db->fieldExists('headline', 'articles')) {
            $this->forge->addColumn('articles', ['headline' => ['type' => 'TEXT', 'null' => false]]);
        }
        if (!$this->db->fieldExists('content', 'articles')) {
            $this->forge->addColumn('articles', ['content' => ['type' => 'TEXT', 'null' => false]]);
        }
        if ($headlineFields === [] && $contentFields === []) {
            return;
        }
        foreach ($this->db->table('articles')->select(array_merge(['id', 'headline', 'content'], $headlineFields, $contentFields))->get()->getResultArray() as $row) {
            $headline = \FusionGen\Localization\JsonTranslations::decode((string) ($row['headline'] ?? ''));
            $content = \FusionGen\Localization\JsonTranslations::decode((string) ($row['content'] ?? ''));
            foreach (self::LOCALES as $locale) {
                if (!isset($headline[$locale])) $headline[$locale] = (string) ($row['headline_' . $locale] ?? '');
                if (!isset($content[$locale])) $content[$locale] = (string) ($row['content_' . $locale] ?? '');
            }
            $this->db->table('articles')->where('id', (int) $row['id'])->update([
                'headline' => json_encode($headline, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'content' => json_encode($content, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            ]);
        }
        foreach ([...$headlineFields, ...$contentFields] as $field) {
            $this->forge->dropColumn('articles', $field);
        }
    }

    public function down(): void
    {
        // The dropped per-language columns are not restored; JSON translation documents are canonical going forward.
    }
}
