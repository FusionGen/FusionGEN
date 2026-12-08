<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Preserves legacy UCP grants while converting identifiers to native slugs. */
final class NormalizeUcpAcl extends Migration
{
    public function up(): void
    {
        $this->normalizePermissions();
        $this->normalizeRoleAssignments();
        $this->normalizeRoleDefinitions();
        $this->preserveStaffAvatarAccess();
    }

    public function down(): void
    {
        // A downgrade would reintroduce CI3-only camelCase ACL identifiers.
    }

    private function normalizePermissions(): void
    {
        foreach ([
            'canUpdateAccountSettings' => 'update_account',
            'canChangeExpansion' => 'change_expansion',
        ] as $legacy => $native) {
            $this->copyPermission(
                'acl_account_permissions',
                ['account_id', 'module'],
                $legacy,
                $native,
            );
            $this->copyPermission(
                'acl_roles_permissions',
                ['role_name', 'module'],
                $legacy,
                $native,
            );
        }
    }

    /** @param list<string> $identityFields */
    private function copyPermission(
        string $table,
        array $identityFields,
        string $legacy,
        string $native,
    ): void {
        if (!$this->db->tableExists($table)) {
            return;
        }

        $rows = $this->db->table($table)
            ->where('module', 'ucp')
            ->where('permission_name', $legacy)
            ->get()
            ->getResultArray();
        foreach ($rows as $row) {
            $identity = [
                'module' => 'ucp',
                'permission_name' => $native,
            ];
            foreach ($identityFields as $field) {
                $identity[$field] = $row[$field];
            }
            $current = $this->db->table($table)
                ->where($identity)
                ->get()
                ->getRowArray();
            if (is_array($current)) {
                $this->db->table($table)->where($identity)->update([
                    'value' => min(
                        (int) $current['value'],
                        (int) $row['value'],
                    ),
                ]);
            } else {
                $this->db->table($table)->insert(
                    $identity + ['value' => (int) $row['value']],
                );
            }
        }
        $this->db->table($table)
            ->where('module', 'ucp')
            ->where('permission_name', $legacy)
            ->delete();
    }

    private function normalizeRoleAssignments(): void
    {
        $this->copyRole('acl_group_roles', ['group_id', 'module']);
        $this->copyRole('acl_account_roles', ['account_id', 'module']);
        $this->copyRole(
            'acl_roles_permissions',
            ['permission_name', 'module'],
        );
    }

    /** @param list<string> $identityFields */
    private function copyRole(string $table, array $identityFields): void
    {
        if (!$this->db->tableExists($table)) {
            return;
        }

        $rows = $this->db->table($table)
            ->where('module', 'ucp')
            ->where('role_name', 'updateAccount')
            ->get()
            ->getResultArray();
        foreach ($rows as $row) {
            $identity = ['module' => 'ucp', 'role_name' => 'update_account'];
            foreach ($identityFields as $field) {
                $identity[$field] = $row[$field];
            }
            if ($this->db->table($table)
                ->where($identity)
                ->countAllResults() === 0) {
                $values = $identity;
                if (array_key_exists('value', $row)) {
                    $values['value'] = (int) $row['value'];
                }
                $this->db->table($table)->insert($values);
            }
        }
        $this->db->table($table)
            ->where('module', 'ucp')
            ->where('role_name', 'updateAccount')
            ->delete();
    }

    private function normalizeRoleDefinitions(): void
    {
        if (!$this->db->tableExists('acl_roles')) {
            return;
        }
        $legacy = $this->db->table('acl_roles')
            ->where('module', 'ucp')
            ->where('name', 'updateAccount')
            ->get()
            ->getRowArray();
        if (!is_array($legacy)) {
            return;
        }
        if ($this->db->table('acl_roles')
            ->where(['module' => 'ucp', 'name' => 'update_account'])
            ->countAllResults() === 0) {
            $this->db->table('acl_roles')->insert([
                'module' => 'ucp',
                'name' => 'update_account',
                'description' => (string) ($legacy['description'] ?? ''),
            ]);
        }
        $this->db->table('acl_roles')
            ->where(['module' => 'ucp', 'name' => 'updateAccount'])
            ->delete();
    }

    private function preserveStaffAvatarAccess(): void
    {
        if (!$this->db->tableExists('acl_group_roles')) {
            return;
        }
        $staffGroups = $this->db->table('acl_group_roles')
            ->select('group_id')
            ->whereIn('module', ['admin', 'mod', 'gm'])
            ->where('role_name', 'view')
            ->groupBy('group_id')
            ->get()
            ->getResultArray();
        foreach ($staffGroups as $group) {
            $identity = [
                'group_id' => (int) $group['group_id'],
                'module' => 'ucp',
                'role_name' => 'staff_avatars',
            ];
            if ($this->db->table('acl_group_roles')
                ->where($identity)
                ->countAllResults() === 0) {
                $this->db->table('acl_group_roles')->insert($identity);
            }
        }
    }
}
