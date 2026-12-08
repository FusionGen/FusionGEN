<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class HardenVoteModule extends Migration
{
    public function up(): void
    {
        $this->normalizePermissions();
        if (!$this->db->tableExists('vote_log')) {
            return;
        }
        $indexes = $this->db->getIndexData('vote_log');
        if (!isset($indexes['vote_log_site_account_time'])) {
            $this->db->query(
                'CREATE INDEX vote_log_site_account_time '
                . 'ON vote_log (vote_site_id, user_id, time)',
            );
        }
        if (!isset($indexes['vote_log_site_ip_time'])) {
            $this->db->query(
                'CREATE INDEX vote_log_site_ip_time '
                . 'ON vote_log (vote_site_id, ip, time)',
            );
        }
    }

    public function down(): void
    {
        // Vote history and ACL assignments are deliberately retained.
    }

    private function normalizePermissions(): void
    {
        $renames = [
            'canViewAdmin' => 'view_admin',
            'canCreate' => 'create',
            'canEdit' => 'edit',
            'canDelete' => 'delete',
        ];
        foreach (['acl_account_permissions', 'acl_roles_permissions'] as $table) {
            if (!$this->db->tableExists($table)) {
                continue;
            }
            foreach ($renames as $legacy => $native) {
                $legacyRows = $this->db->table($table)
                    ->where('module', 'vote')
                    ->where('permission_name', $legacy)
                    ->get()
                    ->getResultArray();
                foreach ($legacyRows as $row) {
                    $identity = ['module' => 'vote', 'permission_name' => $native];
                    foreach (['account_id', 'role_name'] as $field) {
                        if (array_key_exists($field, $row)) {
                            $identity[$field] = $row[$field];
                        }
                    }
                    $existing = $this->db->table($table)->where($identity)->get()->getRowArray();
                    if (is_array($existing)) {
                        $this->db->table($table)->where($identity)->update([
                            'value' => min((int) $existing['value'], (int) $row['value']),
                        ]);
                    } else {
                        $this->db->table($table)->insert($identity + [
                            'value' => (int) $row['value'],
                        ]);
                    }
                }
                $this->db->table($table)
                    ->where('module', 'vote')
                    ->where('permission_name', $legacy)
                    ->delete();
            }
        }
    }
}
