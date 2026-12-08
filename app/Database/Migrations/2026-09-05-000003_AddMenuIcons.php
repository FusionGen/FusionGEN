<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Adds allowlisted visual icons to operator-managed navigation entries. */
final class AddMenuIcons extends Migration
{
    public function up(): void
    {
        if (!$this->db->tableExists('menu') || $this->db->fieldExists('icon', 'menu')) {
            return;
        }

        $this->forge->addColumn('menu', [
            'icon' => [
                'type' => 'VARCHAR',
                'constraint' => 64,
                'null' => false,
                'default' => '',
                'after' => 'name',
            ],
        ]);

        foreach ([
            'news' => 'home',
            'armory' => 'search',
            'page/connect' => 'plug',
            'pvp_statistics' => 'trophy',
            'online' => 'users',
        ] as $link => $icon) {
            $this->db->table('menu')
                ->where('link', $link)
                ->where('icon', '')
                ->update(['icon' => $icon]);
        }
        $this->db->table('menu')
            ->where('lrd', 'D')
            ->where('icon', '')
            ->update(['icon' => 'bars']);
    }

    public function down(): void
    {
        if ($this->db->tableExists('menu') && $this->db->fieldExists('icon', 'menu')) {
            $this->forge->dropColumn('menu', 'icon');
        }
    }
}
