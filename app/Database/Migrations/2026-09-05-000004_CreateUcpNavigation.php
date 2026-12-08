<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Creates the operator-managed, permission-aware UCP navigation. */
final class CreateUcpNavigation extends Migration
{
    public function up(): void
    {
        if (!$this->db->tableExists('menu_ucp')) {
            $this->forge->addField([
                'id' => [
                    'type' => 'INT',
                    'constraint' => 10,
                    'unsigned' => true,
                    'auto_increment' => true,
                ],
                'name' => ['type' => 'TEXT'],
                'description' => ['type' => 'TEXT'],
                'link' => ['type' => 'VARCHAR', 'constraint' => 2048],
                'icon' => ['type' => 'VARCHAR', 'constraint' => 64, 'default' => ''],
                'order' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 1],
                'group' => ['type' => 'TINYINT', 'constraint' => 3, 'unsigned' => true, 'default' => 1],
                'permission' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
                'permissionModule' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
                'enabled' => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 1],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['enabled', 'group', 'order']);
            $this->forge->createTable('menu_ucp', true);
        } elseif (!$this->db->fieldExists('enabled', 'menu_ucp')) {
            $this->forge->addColumn('menu_ucp', [
                'enabled' => [
                    'type' => 'TINYINT',
                    'constraint' => 1,
                    'unsigned' => true,
                    'default' => 1,
                    'after' => 'permissionModule',
                ],
            ]);
        }

        if ($this->db->table('menu_ucp')->countAllResults() === 0) {
            $this->db->table('menu_ucp')->insertBatch($this->defaults());
        }
    }

    public function down(): void
    {
        $this->forge->dropTable('menu_ucp', true);
    }

    /** @return list<array<string, int|string|null>> */
    private function defaults(): array
    {
        return [
            $this->row(1, 'overview', 'user', 'ucp', 'view', 1),
            $this->row(2, 'settings', 'cog', 'ucp', 'update_account', 1),
            $this->row(3, 'security', 'shield', 'ucp', 'update_account', 1),
            $this->row(4, 'avatar', 'picture-o', 'ucp', 'view', 1),
            $this->row(5, 'expansion', 'globe', 'ucp', 'change_expansion', 1),
            $this->row(1, 'vote', 'check-square-o', 'vote', 'view', 2),
            $this->row(2, 'donate', 'heart', 'donate', 'view', 2),
            $this->row(3, 'store', 'shopping-cart', 'store', 'view', 2),
            $this->row(4, 'teleport', 'map-marker', 'teleport', 'view', 2),
            $this->row(1, 'moderation', 'gavel', 'gm', 'view', 3),
            $this->row(2, 'administration', 'cogs', 'admin', 'view_dashboard', 3),
        ];
    }

    /** @return array<string, int|string|null> */
    private function row(
        int $order,
        string $key,
        string $icon,
        string $permissionModule,
        string $permission,
        int $group,
    ): array {
        $links = [
            'overview' => 'ucp',
            'settings' => 'ucp/settings',
            'security' => 'ucp/security',
            'avatar' => 'ucp/avatar',
            'expansion' => 'ucp/expansion',
            'vote' => 'vote',
            'donate' => 'donate',
            'store' => 'store',
            'teleport' => 'teleport',
            'moderation' => 'gm',
            'administration' => 'admin',
        ];

        return [
            'name' => json_encode($this->names()[$key], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'description' => '{}',
            'link' => $links[$key],
            'icon' => $icon,
            'order' => $order,
            'group' => $group,
            'permission' => $permission,
            'permissionModule' => $permissionModule,
            'enabled' => 1,
        ];
    }

    /** @return array<string, array<string, string>> */
    private function names(): array
    {
        return [
            'overview' => [
                'en' => 'Account overview',
                'fr' => 'Aperçu du compte',
                'es' => 'Resumen de la cuenta',
                'ro' => 'Prezentare cont',
                'de' => 'Kontoübersicht',
            ],
            'settings' => [
                'en' => 'Account settings',
                'fr' => 'Paramètres du compte',
                'es' => 'Ajustes de cuenta',
                'ro' => 'Setări cont',
                'de' => 'Kontoeinstellungen',
            ],
            'security' => [
                'en' => 'Security',
                'fr' => 'Sécurité',
                'es' => 'Seguridad',
                'ro' => 'Securitate',
                'de' => 'Sicherheit',
            ],
            'avatar' => [
                'en' => 'Change avatar',
                'fr' => 'Changer l\'avatar',
                'es' => 'Cambiar avatar',
                'ro' => 'Schimbă avatarul',
                'de' => 'Avatar ändern',
            ],
            'expansion' => [
                'en' => 'Change expansion',
                'fr' => 'Changer l\'extension',
                'es' => 'Cambiar expansión',
                'ro' => 'Schimbă expansiunea',
                'de' => 'Erweiterung ändern',
            ],
            'vote' => [
                'en' => 'Vote',
                'fr' => 'Voter',
                'es' => 'Votar',
                'ro' => 'Votează',
                'de' => 'Abstimmen',
            ],
            'donate' => [
                'en' => 'Donate',
                'fr' => 'Faire un don',
                'es' => 'Donar',
                'ro' => 'Donează',
                'de' => 'Spenden',
            ],
            'store' => [
                'en' => 'Store',
                'fr' => 'Boutique',
                'es' => 'Tienda',
                'ro' => 'Magazin',
                'de' => 'Shop',
            ],
            'teleport' => [
                'en' => 'Teleport',
                'fr' => 'Téléportation',
                'es' => 'Teletransporte',
                'ro' => 'Teleportare',
                'de' => 'Teleportieren',
            ],
            'moderation' => [
                'en' => 'Moderation',
                'fr' => 'Modération',
                'es' => 'Moderación',
                'ro' => 'Moderare',
                'de' => 'Moderation',
            ],
            'administration' => [
                'en' => 'Administration',
                'fr' => 'Administration',
                'es' => 'Administración',
                'ro' => 'Administrare',
                'de' => 'Administration',
            ],
        ];
    }
}
