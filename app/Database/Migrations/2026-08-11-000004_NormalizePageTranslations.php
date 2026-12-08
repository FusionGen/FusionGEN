<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Normalizes legacy page translation keys and makes page content multilingual JSON. */
final class NormalizePageTranslations extends Migration
{
    private const LEGACY = ['english' => 'en', 'german' => 'de', 'spanish' => 'es', 'french' => 'fr', 'norwegian' => 'no', 'romanian' => 'ro', 'swedish' => 'se', 'russian' => 'ru', 'chinese' => 'zh', 'korean' => 'ko'];

    public function up(): void
    {
        if (!$this->db->tableExists('pages')) {
            return;
        }
        foreach ($this->db->table('pages')->select('id, name, content')->get()->getResultArray() as $row) {
            $legacy = json_decode((string) ($row['name'] ?? ''), true);
            $name = [];
            if (is_array($legacy)) {
                foreach ($legacy as $key => $value) {
                    if (!is_string($key) || !is_string($value)) continue;
                    $locale = self::LEGACY[$key] ?? $key;
                    // Already-canonical translations take precedence; never replace them with blanks.
                    if (!isset($name[$locale]) || $key === $locale) $name[$locale] = $value;
                }
            } else {
                $name['en'] = (string) ($row['name'] ?? '');
            }
            $content = json_decode((string) ($row['content'] ?? ''), true);
            if (!is_array($content)) {
                $content = ['en' => (string) ($row['content'] ?? '')];
            }
            $this->db->table('pages')->where('id', (int) $row['id'])->update([
                'name' => json_encode($name, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'content' => json_encode($content, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            ]);
        }
    }

    public function down(): void
    {
        // The legacy language keys are not restored; JSON translation documents keyed by locale are canonical going forward.
    }
}
