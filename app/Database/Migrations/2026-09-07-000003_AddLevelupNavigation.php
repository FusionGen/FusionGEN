<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Adds the permission-aware UCP entry for the native level-up module. */
final class AddLevelupNavigation extends Migration
{
    public function up(): void
    {
        if (!$this->db->tableExists('menu_ucp')) {
            return;
        }
        if ($this->db->table('menu_ucp')->where('link', 'levelup')->countAllResults() > 0) {
            return;
        }

        $maximum = $this->db->table('menu_ucp')
            ->selectMax('order', 'maximum')
            ->where('group', 2)
            ->get()
            ->getRowArray();
        $this->db->table('menu_ucp')->insert([
            'name' => json_encode([
                'en' => 'Character level-up',
                'fr' => 'Niveau de personnage',
                'es' => 'Subir nivel del personaje',
                'ro' => 'Creștere nivel personaj',
                'de' => 'Charakter aufleveln',
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'description' => json_encode([
                'en' => 'Purchase a higher level for an offline character.',
                'fr' => 'Achète un niveau supérieur pour un personnage hors ligne.',
                'es' => 'Compra un nivel superior para un personaje desconectado.',
                'ro' => 'Cumpără un nivel mai mare pentru un personaj offline.',
                'de' => 'Kaufe ein höheres Level für einen ausgeloggten Charakter.',
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'link' => 'levelup',
            'icon' => 'level-up',
            'order' => max(0, (int) ($maximum['maximum'] ?? 0)) + 1,
            'group' => 2,
            'permission' => 'view',
            'permissionModule' => 'levelup',
            'enabled' => 1,
        ]);
    }

    public function down(): void
    {
        if (!$this->db->tableExists('menu_ucp')) {
            return;
        }
        $this->db->table('menu_ucp')
            ->where('link', 'levelup')
            ->where('permissionModule', 'levelup')
            ->delete();
    }
}
