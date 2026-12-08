<?php

declare(strict_types=1);

namespace Modules\Recruitafriend\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Adds the permission-aware UCP link without modifying the UCP module. */
final class AddRafNavigation extends Migration
{
    public function up(): void
    {
        if (!$this->db->tableExists('menu_ucp')
            || $this->db->table('menu_ucp')->where('link', 'recruitafriend')->countAllResults() > 0
        ) {
            return;
        }

        $maximum = $this->db->table('menu_ucp')
            ->selectMax('order', 'maximum')
            ->where('group', 2)
            ->get()
            ->getRowArray();
        $this->db->table('menu_ucp')->insert([
            'name' => json_encode([
                'en' => 'Recruit a friend',
                'fr' => 'Parrainer un ami',
                'es' => 'Recomienda a un amigo',
                'ro' => 'Invită un prieten',
                'de' => 'Freunde werben',
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'description' => json_encode([
                'en' => 'Invite friends with your personal link.',
                'fr' => 'Invite des amis avec ton lien personnel.',
                'es' => 'Invita a tus amigos con tu enlace personal.',
                'ro' => 'Invită prieteni cu linkul tău personal.',
                'de' => 'Lade Freunde mit deinem persönlichen Link ein.',
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'link' => 'recruitafriend',
            'icon' => 'share',
            'order' => max(0, (int) ($maximum['maximum'] ?? 0)) + 1,
            'group' => 2,
            'permission' => 'view',
            'permissionModule' => 'recruitafriend',
            'enabled' => 1,
        ]);
        service('fusionDataCache')->delete('ucp_navigation_rows');
    }

    public function down(): void
    {
        // Navigation is user-configurable and must not be removed on rollback.
    }
}
