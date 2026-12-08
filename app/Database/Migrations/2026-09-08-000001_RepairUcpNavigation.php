<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Repairs older UCP navigation tables and restores missing native entries. */
final class RepairUcpNavigation extends Migration
{
    public function up(): void
    {
        if (!$this->db->tableExists('menu_ucp')) {
            $this->createTable();
        } else {
            $this->ensureColumns();
            $this->ensureVisibilityIndex();
        }

        $table = $this->db->table('menu_ucp');
        foreach ($this->defaults() as $row) {
            if ($table->where('link', $row['link'])->countAllResults() > 0) {
                continue;
            }

            $table->insert($row);
        }
    }

    public function down(): void
    {
        // Repair migrations do not remove operator-managed navigation data.
    }

    private function createTable(): void
    {
        $this->forge->addField([
            'id' => [
                'type' => 'INT',
                'constraint' => 10,
                'unsigned' => true,
                'auto_increment' => true,
            ],
            ...$this->columns(),
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(
            ['enabled', 'group', 'order'],
            false,
            false,
            'menu_ucp_visibility_order',
        );
        $this->forge->createTable('menu_ucp', true);
    }

    private function ensureColumns(): void
    {
        foreach ($this->columns() as $name => $definition) {
            if ($this->db->fieldExists($name, 'menu_ucp')) {
                continue;
            }

            if (in_array($name, ['name', 'description'], true)) {
                $definition['null'] = true;
            }
            $this->forge->addColumn('menu_ucp', [$name => $definition]);
        }
    }

    private function ensureVisibilityIndex(): void
    {
        foreach ($this->db->getIndexData('menu_ucp') as $index) {
            if (($index->fields ?? null) === ['enabled', 'group', 'order']) {
                return;
            }
        }

        $this->forge->addKey(
            ['enabled', 'group', 'order'],
            false,
            false,
            'menu_ucp_visibility_order',
        );
        $this->forge->processIndexes('menu_ucp');
    }

    /** @return array<string, array<string, bool|int|string>> */
    private function columns(): array
    {
        return [
            'name' => ['type' => 'TEXT'],
            'description' => ['type' => 'TEXT'],
            'link' => [
                'type' => 'VARCHAR',
                'constraint' => 2048,
                'default' => '',
            ],
            'icon' => [
                'type' => 'VARCHAR',
                'constraint' => 64,
                'default' => '',
            ],
            'order' => [
                'type' => 'INT',
                'constraint' => 10,
                'unsigned' => true,
                'default' => 1,
            ],
            'group' => [
                'type' => 'TINYINT',
                'constraint' => 3,
                'unsigned' => true,
                'default' => 1,
            ],
            'permission' => [
                'type' => 'VARCHAR',
                'constraint' => 80,
                'null' => true,
            ],
            'permissionModule' => [
                'type' => 'VARCHAR',
                'constraint' => 80,
                'null' => true,
            ],
            'enabled' => [
                'type' => 'TINYINT',
                'constraint' => 1,
                'unsigned' => true,
                'default' => 1,
            ],
        ];
    }

    /** @return list<array<string, int|string|null>> */
    private function defaults(): array
    {
        return [
            $this->row(1, 1, 'overview', 'ucp', 'user', 'ucp', 'view'),
            $this->row(2, 1, 'settings', 'ucp/settings', 'cog', 'ucp', 'update_account'),
            $this->row(3, 1, 'security', 'ucp/security', 'shield', 'ucp', 'update_account'),
            $this->row(4, 1, 'avatar', 'ucp/avatar', 'picture-o', 'ucp', 'view'),
            $this->row(5, 1, 'expansion', 'ucp/expansion', 'globe', 'ucp', 'change_expansion'),
            $this->row(6, 1, 'messages', 'messages', 'envelope', 'messages', 'view'),
            $this->row(1, 2, 'vote', 'vote', 'check-square-o', 'vote', 'view'),
            $this->row(2, 2, 'donate', 'donate', 'heart', 'donate', 'view'),
            $this->row(3, 2, 'store', 'store', 'shopping-cart', 'store', 'view'),
            $this->row(4, 2, 'teleport', 'teleport', 'map-marker', 'teleport', 'view'),
            $this->row(5, 2, 'unstuck', 'unstuck', 'life-ring', 'unstuck', 'view'),
            $this->row(6, 2, 'levelup', 'levelup', 'level-up', 'levelup', 'view'),
            $this->row(1, 3, 'gm', 'gm', 'gavel', 'gm', 'view'),
            $this->row(2, 3, 'admin', 'admin', 'cogs', 'admin', 'view_dashboard'),
        ];
    }

    /** @return array<string, int|string|null> */
    private function row(
        int $order,
        int $group,
        string $key,
        string $link,
        string $icon,
        string $permissionModule,
        string $permission,
    ): array {
        return [
            'name' => json_encode(
                $this->names()[$key],
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE,
            ),
            'description' => json_encode(
                $this->descriptions()[$key] ?? [],
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE,
            ),
            'link' => $link,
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
                'fr' => 'Changer avatar',
                'es' => 'Cambiar avatar',
                'ro' => 'Schimbă avatarul',
                'de' => 'Avatar ändern',
            ],
            'expansion' => [
                'en' => 'Change expansion',
                'fr' => 'Changer extension',
                'es' => 'Cambiar expansión',
                'ro' => 'Schimbă expansiunea',
                'de' => 'Erweiterung ändern',
            ],
            'messages' => [
                'en' => 'Private messages',
                'fr' => 'Messages privés',
                'es' => 'Mensajes privados',
                'ro' => 'Mesaje private',
                'de' => 'Private Nachrichten',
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
            'unstuck' => [
                'en' => 'Character unstuck',
                'fr' => 'Débloquer un personnage',
                'es' => 'Desatascar personaje',
                'ro' => 'Deblocare personaj',
                'de' => 'Charakter befreien',
            ],
            'levelup' => [
                'en' => 'Character level-up',
                'fr' => 'Niveau de personnage',
                'es' => 'Subir nivel del personaje',
                'ro' => 'Creștere nivel personaj',
                'de' => 'Charakter aufleveln',
            ],
            'gm' => [
                'en' => 'Game Master',
                'fr' => 'Maître de jeu',
                'es' => 'Game Master',
                'ro' => 'Game Master',
                'de' => 'Game Master',
            ],
            'admin' => [
                'en' => 'Administration',
                'fr' => 'Administration',
                'es' => 'Administración',
                'ro' => 'Administrare',
                'de' => 'Administration',
            ],
        ];
    }

    /** @return array<string, array<string, string>> */
    private function descriptions(): array
    {
        return [
            'messages' => [
                'en' => 'Read and send private messages.',
                'fr' => 'Lire et envoyer des messages privés.',
                'es' => 'Lee y envía mensajes privados.',
                'ro' => 'Citește și trimite mesaje private.',
                'de' => 'Private Nachrichten lesen und senden.',
            ],
            'unstuck' => [
                'en' => 'Move an offline character to its home location.',
                'fr' => 'Ramène un personnage hors ligne à son foyer.',
                'es' => 'Devuelve un personaje desconectado a su hogar.',
                'ro' => 'Mută un personaj offline la locația sa de origine.',
                'de' => 'Bringe einen ausgeloggten Charakter zu seinem Heimatort.',
            ],
            'levelup' => [
                'en' => 'Purchase a higher level for an offline character.',
                'fr' => 'Achète un niveau supérieur pour un personnage hors ligne.',
                'es' => 'Compra un nivel superior para un personaje desconectado.',
                'ro' => 'Cumpără un nivel mai mare pentru un personaj offline.',
                'de' => 'Kaufe ein höheres Level für einen ausgeloggten Charakter.',
            ],
        ];
    }
}
