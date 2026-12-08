<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Preserves existing administrator grants when native admin permissions expand. */
final class ExpandAdminPermissions extends Migration
{
    /** @var array<string, list<string>> */
    private const SOURCES = [
        'view_dashboard' => ['view', 'manage_settings'],
        'manage_acl' => ['viewPermissions', 'addPermissions', 'editPermissions', 'deletePermissions', 'manage_settings'],
        'manage_accounts' => ['viewAccounts', 'editAccounts', 'manage_settings'],
        'manage_menu' => ['viewMenuLinks', 'addMenuLinks', 'editMenuLinks', 'deleteMenuLinks', 'manage_settings'],
        'manage_sideboxes' => ['viewSideboxes', 'addSideboxes', 'editSideboxes', 'deleteSideboxes', 'manage_settings'],
        'manage_slider' => ['viewSlider', 'addSlider', 'editSlider', 'deleteSlider', 'manage_settings'],
        'view_logs' => ['viewLogs', 'manage_settings'],
        'manage_email' => ['viewLogs', 'manage_settings'],
        'manage_cache' => ['viewCache', 'emptyCache', 'manage_settings'],
        'view_sessions' => ['viewSessions', 'manage_settings'],
        'manage_backups' => ['viewBackups', 'generateBackup', 'editBackupSettings', 'executeBackupActions', 'manage_settings'],
    ];

    public function up(): void
    {
        $this->copyAccountGrants();
        $this->copyRoleGrants();
    }

    public function down(): void
    {
        foreach (array_keys(self::SOURCES) as $permission) {
            $this->db->table('acl_account_permissions')->where(['module' => 'admin', 'permission_name' => $permission])->delete();
            $this->db->table('acl_roles_permissions')->where(['module' => 'admin', 'permission_name' => $permission])->delete();
        }
    }

    private function copyAccountGrants(): void
    {
        if (!$this->db->tableExists('acl_account_permissions')) {
            return;
        }
        foreach (self::SOURCES as $target => $sources) {
            $rows = $this->db->table('acl_account_permissions')
                ->select('account_id')
                ->where('module', 'admin')
                ->where('value', 1)
                ->whereIn('permission_name', $sources)
                ->get()
                ->getResultArray();
            foreach ($rows as $row) {
                $key = ['account_id' => (int) $row['account_id'], 'module' => 'admin', 'permission_name' => $target];
                if ($this->db->table('acl_account_permissions')->where($key)->countAllResults() === 0) {
                    $this->db->table('acl_account_permissions')->insert($key + ['value' => 1]);
                }
            }
        }
    }

    private function copyRoleGrants(): void
    {
        if (!$this->db->tableExists('acl_roles_permissions')) {
            return;
        }
        foreach (self::SOURCES as $target => $sources) {
            $rows = $this->db->table('acl_roles_permissions')
                ->select('role_name')
                ->where('module', 'admin')
                ->where('value', 1)
                ->whereIn('permission_name', $sources)
                ->get()
                ->getResultArray();
            foreach ($rows as $row) {
                $key = ['role_name' => (string) $row['role_name'], 'module' => 'admin', 'permission_name' => $target];
                if ($this->db->table('acl_roles_permissions')->where($key)->countAllResults() === 0) {
                    $this->db->table('acl_roles_permissions')->insert($key + ['value' => 1]);
                }
            }
        }
    }
}
