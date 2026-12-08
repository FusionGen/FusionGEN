<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Adds the permission-aware UCP entry for the native unstuck module. */
final class AddUnstuckNavigation extends Migration
{
    public function up(): void
    {
        if (!$this->db->tableExists('menu_ucp')) {
            return;
        }
        if ($this->db->table('menu_ucp')->where('link', 'unstuck')->countAllResults() > 0) {
            return;
        }

        $maximum = $this->db->table('menu_ucp')
            ->selectMax('order', 'maximum')
            ->where('group', 2)
            ->get()
            ->getRowArray();
        $this->db->table('menu_ucp')->insert([
            'name' => json_encode([
                'en' => 'Character unstuck',
                'fr' => 'Débloquer un personnage',
                'es' => 'Desatascar personaje',
                'ro' => 'Deblocare personaj',
                'de' => 'Charakter befreien',
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'description' => json_encode([
                'en' => 'Move an offline character to its home location.',
                'fr' => 'Ramène un personnage hors ligne à son foyer.',
                'es' => 'Devuelve un personaje desconectado a su hogar.',
                'ro' => 'Mută un personaj offline la locația sa de origine.',
                'de' => 'Bringe einen ausgeloggten Charakter zu seinem Heimatort.',
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'link' => 'unstuck',
            'icon' => 'life-ring',
            'order' => max(0, (int) ($maximum['maximum'] ?? 0)) + 1,
            'group' => 2,
            'permission' => 'view',
            'permissionModule' => 'unstuck',
            'enabled' => 1,
        ]);
    }

    public function down(): void
    {
        if (!$this->db->tableExists('menu_ucp')) {
            return;
        }
        $this->db->table('menu_ucp')
            ->where('link', 'unstuck')
            ->where('permissionModule', 'unstuck')
            ->delete();
    }
}
