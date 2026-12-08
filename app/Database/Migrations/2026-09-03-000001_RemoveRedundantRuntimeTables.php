<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Moves page access into the established ACL and removes unused runtime tables. */
final class RemoveRedundantRuntimeTables extends Migration
{
    public function up(): void
    {
        $this->normalizePageAclNamespace();
        $this->normalizeRestrictedPagePermissions();
        $this->migrateDirectPageAccess();

        foreach (['fg_page_account_access', 'fg_sessions', 'ci_sessions'] as $table) {
            $this->forge->dropTable($table, true);
        }
    }

    public function down(): void
    {
        // A downgrade would restore redundant storage and split the ACL again.
    }

    private function normalizePageAclNamespace(): void
    {
        $tables = [
            'acl_roles' => ['name'],
            'acl_roles_permissions' => ['role_name', 'permission_name'],
            'acl_group_roles' => ['group_id', 'role_name'],
            'acl_account_roles' => ['account_id', 'role_name'],
            'acl_account_permissions' => ['account_id', 'permission_name'],
        ];
        foreach ($tables as $table => $identityFields) {
            $this->normalizeAclTable($table, $identityFields);
        }
    }

    /** @param list<string> $identityFields */
    private function normalizeAclTable(string $table, array $identityFields): void
    {
        if (!$this->db->tableExists($table)) {
            return;
        }

        $rows = $this->db->table($table)
            ->where('module', '--PAGE--')
            ->get()
            ->getResultArray();
        foreach ($rows as $row) {
            $identity = ['module' => 'page'];
            foreach ($identityFields as $field) {
                $identity[$field] = $row[$field];
            }

            $target = $this->db->table($table)->where($identity)->get()->getRowArray();
            if (!is_array($target)) {
                $this->db->table($table)->insert(array_replace($row, ['module' => 'page']));
            } elseif (array_key_exists('value', $row)) {
                $this->db->table($table)->where($identity)->update([
                    'value' => min((int) $target['value'], (int) $row['value']),
                ]);
            }
        }

        $this->db->table($table)->where('module', '--PAGE--')->delete();
    }

    private function normalizeRestrictedPagePermissions(): void
    {
        if (!$this->db->tableExists('pages')) {
            return;
        }

        $pages = $this->db->table('pages')
            ->select('id')
            ->where('permission', 'native_restricted')
            ->get()
            ->getResultArray();
        foreach ($pages as $page) {
            $id = (int) $page['id'];
            $this->db->table('pages')->where('id', $id)->update([
                'permission' => 'page_' . $id,
            ]);
        }
    }

    private function migrateDirectPageAccess(): void
    {
        if (
            !$this->db->tableExists('fg_page_account_access')
            || !$this->db->tableExists('pages')
            || !$this->db->tableExists('acl_account_permissions')
        ) {
            return;
        }

        $rows = $this->db->table('fg_page_account_access AS access')
            ->select('access.account_id, pages.permission')
            ->join('pages', 'pages.id = access.page_id', 'inner')
            ->where('pages.permission !=', '')
            ->get()
            ->getResultArray();
        foreach ($rows as $row) {
            $grant = [
                'account_id' => (int) $row['account_id'],
                'permission_name' => (string) $row['permission'],
                'module' => 'page',
            ];
            if ($this->db->table('acl_account_permissions')->where($grant)->countAllResults() === 0) {
                $this->db->table('acl_account_permissions')->insert($grant + ['value' => 1]);
            }
        }
    }
}
