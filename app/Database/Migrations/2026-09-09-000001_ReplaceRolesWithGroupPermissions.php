<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Replaces the legacy role graph with direct, auditable group permissions. */
final class ReplaceRolesWithGroupPermissions extends Migration
{
    private const LEGACY_TABLES = [
        'acl_account_roles',
        'acl_group_roles',
        'acl_roles_permissions',
        'acl_roles',
        'acl_account_permissions',
    ];

    public function up(): void
    {
        $this->createGroupPermissionsTable();
        $this->migrateGroupGrants();
        $this->migrateAccountGrants();
        $this->normalizeGroupGrants();

        foreach (self::LEGACY_TABLES as $table) {
            if ($this->db->tableExists($table)) {
                $this->forge->dropTable($table, true);
            }
        }
    }

    public function down(): void
    {
        // The removed role graph cannot be reconstructed without losing group changes.
    }

    private function createGroupPermissionsTable(): void
    {
        if ($this->db->tableExists('acl_group_permissions')) {
            return;
        }

        $this->forge->addField([
            'group_id' => [
                'type' => 'INT',
                'constraint' => 10,
                'unsigned' => true,
            ],
            'permission_name' => [
                'type' => 'VARCHAR',
                'constraint' => 80,
            ],
            'module' => [
                'type' => 'VARCHAR',
                'constraint' => 80,
            ],
            'value' => [
                'type' => 'TINYINT',
                'constraint' => 1,
                'unsigned' => true,
                'default' => 1,
            ],
        ]);
        $this->forge->addKey(['group_id', 'permission_name', 'module'], true);
        $this->forge->addKey(['module', 'permission_name'], false, false, 'acl_group_permission_lookup');
        $this->forge->addForeignKey(
            'group_id',
            'acl_groups',
            'id',
            'CASCADE',
            'CASCADE',
            'FK_acl_group_permissions_group',
        );
        $this->forge->createTable('acl_group_permissions', true);
    }

    private function migrateGroupGrants(): void
    {
        if (!$this->db->tableExists('acl_group_roles')) {
            return;
        }

        $roles = $this->db->table('acl_group_roles')->select('*')->get()->getResultArray();
        foreach ($roles as $role) {
            $groupId = (int) ($role['group_id'] ?? 0);
            $module = trim((string) ($role['module'] ?? ''));
            $name = trim((string) ($role['role_name'] ?? ''));
            if ($groupId <= 0 || $module === '' || $name === '') {
                continue;
            }

            $grants = $this->legacyRoleGrants($module, $name);
            if ($grants === []) {
                $grants[] = ['permission_name' => $name, 'value' => 1];
            }
            foreach ($grants as $grant) {
                $this->mergeGrant(
                    $groupId,
                    $module,
                    (string) $grant['permission_name'],
                    (bool) $grant['value'],
                );
            }
        }
    }

    private function migrateAccountGrants(): void
    {
        $accounts = [];
        if ($this->db->tableExists('acl_account_permissions')) {
            foreach ($this->db->table('acl_account_permissions')->select('account_id')->distinct()->get()->getResultArray() as $row) {
                $accounts[] = (int) $row['account_id'];
            }
        }
        if ($this->db->tableExists('acl_account_roles')) {
            foreach ($this->db->table('acl_account_roles')->select('account_id')->distinct()->get()->getResultArray() as $row) {
                $accounts[] = (int) $row['account_id'];
            }
        }

        foreach (array_unique(array_filter($accounts)) as $accountId) {
            $groupId = $this->accountGroup($accountId);
            if ($this->db->tableExists('acl_account_permissions')) {
                $rows = $this->db->table('acl_account_permissions')
                    ->select('module, permission_name, value')
                    ->where('account_id', $accountId)
                    ->get()
                    ->getResultArray();
                foreach ($rows as $row) {
                    $this->mergeGrant(
                        $groupId,
                        (string) $row['module'],
                        (string) $row['permission_name'],
                        (bool) $row['value'],
                    );
                }
            }
            if (!$this->db->tableExists('acl_account_roles')) {
                continue;
            }
            $roles = $this->db->table('acl_account_roles')
                ->select('module, role_name')
                ->where('account_id', $accountId)
                ->get()
                ->getResultArray();
            foreach ($roles as $role) {
                $module = (string) $role['module'];
                $name = (string) $role['role_name'];
                $grants = $this->legacyRoleGrants($module, $name);
                if ($grants === []) {
                    $grants[] = ['permission_name' => $name, 'value' => 1];
                }
                foreach ($grants as $grant) {
                    $this->mergeGrant(
                        $groupId,
                        $module,
                        (string) $grant['permission_name'],
                        (bool) $grant['value'],
                    );
                }
            }
        }
    }

    /** @return list<array<string, mixed>> */
    private function legacyRoleGrants(string $module, string $role): array
    {
        if (!$this->db->tableExists('acl_roles_permissions')) {
            return [];
        }

        return $this->db->table('acl_roles_permissions')
            ->select('permission_name, value')
            ->where(['module' => $module, 'role_name' => $role])
            ->get()
            ->getResultArray();
    }

    private function accountGroup(int $accountId): int
    {
        $name = 'account:' . $accountId;
        $existing = $this->db->table('acl_groups')->select('id')->where('name', $name)->get()->getRowArray();
        if (is_array($existing)) {
            $groupId = (int) $existing['id'];
        } else {
            $this->db->table('acl_groups')->insert([
                'name' => $name,
                'color' => '#6C757D',
                'description' => '',
            ]);
            $groupId = (int) $this->db->insertID();
        }
        $membership = ['account_id' => $accountId, 'group_id' => $groupId];
        if ($this->db->table('acl_account_groups')->where($membership)->countAllResults() === 0) {
            $this->db->table('acl_account_groups')->insert($membership);
        }

        return $groupId;
    }

    private function mergeGrant(int $groupId, string $module, string $permission, bool $value): void
    {
        $module = trim($module);
        $permission = trim($permission);
        if ($module === '' || $permission === '') {
            return;
        }
        $key = [
            'group_id' => $groupId,
            'module' => $module,
            'permission_name' => $permission,
        ];
        $existing = $this->db->table('acl_group_permissions')
            ->select('value')
            ->where($key)
            ->get()
            ->getRowArray();
        if (is_array($existing)) {
            $this->db->table('acl_group_permissions')->where($key)->update([
                'value' => (int) ((bool) $existing['value'] && $value),
            ]);

            return;
        }
        $this->db->table('acl_group_permissions')->insert($key + ['value' => (int) $value]);
    }

    private function normalizeGroupGrants(): void
    {
        $rows = $this->db->table('acl_group_permissions')->select('*')->get()->getResultArray();
        foreach ($rows as $row) {
            $groupId = (int) $row['group_id'];
            $module = match ((string) $row['module']) {
                '--MENU--' => 'menu',
                '--SIDEBOX--' => 'sidebox',
                'login', 'password_recovery' => 'auth',
                default => (string) $row['module'],
            };
            $permission = (string) $row['permission_name'];
            $targets = $this->permissionAliases($module, $permission);
            if ($targets === []) {
                $snakeCase = strtolower((string) preg_replace('/(?<!^)[A-Z]/', '_$0', $permission));
                $targets = [$snakeCase];
            }
            foreach ($targets as $target) {
                $this->mergeGrant($groupId, $module, $target, (bool) $row['value']);
            }
            if ($module !== $row['module'] || !in_array($permission, $targets, true)) {
                $this->db->table('acl_group_permissions')->where([
                    'group_id' => $groupId,
                    'module' => $row['module'],
                    'permission_name' => $permission,
                ])->delete();
            }
        }
    }

    /** @return list<string> */
    private function permissionAliases(string $module, string $permission): array
    {
        $aliases = [
            'admin' => [
                'view' => ['view_dashboard'],
                'manageAccounts' => ['manage_accounts'],
                'manageMenu' => ['manage_menu'],
                'manageSideboxes' => ['manage_sideboxes'],
                'manageSlider' => ['manage_slider'],
                'viewLogs' => ['view_logs'],
                'viewSessions' => ['view_sessions'],
                'manageCache' => ['manage_cache'],
                'manageModules' => ['manage_modules', 'manage_module_configs'],
                'managePermissions' => ['manage_acl'],
                'manageTheme' => ['manage_theme'],
                'viewLanguage' => ['manage_settings'],
                'editSystemSettings' => ['manage_settings'],
                'globalMaintenance' => ['manage_settings'],
                'editBackupSettings' => ['manage_backups'],
                'executeBackupActions' => ['manage_backups'],
                'generateBackup' => ['manage_backups'],
                'viewBackups' => ['manage_backups'],
            ],
            'changelog' => [
                'manage' => ['view_admin', 'add_category', 'edit_category', 'delete_category', 'add_change', 'edit_change', 'delete_change'],
            ],
            'donate' => [
                'administrate' => ['view_admin', 'manage_packages', 'complete_manually'],
            ],
            'gm' => [
                'manageTickets' => ['view', 'view_tickets', 'manage_tickets'],
            ],
            'news' => [
                'use' => ['add_comment'],
                'moderate' => ['remove_comment', 'post_comment_as_staff'],
                'manage' => ['manage', 'create', 'edit', 'delete'],
            ],
            'page' => [
                'manage' => ['manage', 'create', 'edit', 'delete'],
            ],
            'sidebox_language_picker' => [
                'use' => ['view'],
            ],
            'sidebox_poll' => [
                'use' => ['vote'],
                'manage' => ['manage', 'create', 'edit', 'delete'],
            ],
            'sidebox_shoutbox' => [
                'use' => ['shout'],
                'moderate' => ['removeShout', 'shoutAsStaff'],
            ],
            'store' => [
                'moderate' => ['view_orders', 'refund_orders'],
                'manage' => ['view_items', 'add_items', 'remove_items', 'edit_items', 'add_groups', 'remove_groups', 'edit_groups'],
            ],
            'teleport' => [
                'manage' => ['view_admin', 'add', 'edit', 'remove'],
            ],
            'ucp' => [
                'updateAccount' => ['update_account'],
            ],
            'vote' => [
                'manage' => ['view_admin', 'create', 'edit', 'delete'],
            ],
        ];

        return $aliases[$module][$permission] ?? [$permission];
    }
}
