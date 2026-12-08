<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Converts the CI3-only --MENU-- marker while preserving every assignment. */
final class NormalizeMenuAclNamespace extends Migration
{
    public function up(): void
    {
        $tables = [
            'acl_roles' => ['name'],
            'acl_roles_permissions' => ['role_name', 'permission_name'],
            'acl_group_roles' => ['group_id', 'role_name'],
            'acl_account_roles' => ['account_id', 'role_name'],
            'acl_account_permissions' => ['account_id', 'permission_name'],
        ];
        foreach ($tables as $table => $identityFields) {
            $this->normalize($table, $identityFields);
        }
    }

    public function down(): void
    {
        // A downgrade would reintroduce a CI3-only ACL namespace.
    }

    /** @param list<string> $identityFields */
    private function normalize(string $table, array $identityFields): void
    {
        if (!$this->db->tableExists($table)) {
            return;
        }

        $legacyRows = $this->db->table($table)
            ->where('module', '--MENU--')
            ->get()
            ->getResultArray();
        foreach ($legacyRows as $legacyRow) {
            $identity = ['module' => 'menu'];
            foreach ($identityFields as $field) {
                $identity[$field] = $legacyRow[$field];
            }

            $target = $this->db->table($table)->where($identity)->get()->getRowArray();
            if (!is_array($target)) {
                $this->db->table($table)->insert(array_replace($legacyRow, ['module' => 'menu']));
            } elseif (array_key_exists('value', $legacyRow)) {
                // An explicit deny always wins when both namespaces contain the same grant.
                $this->db->table($table)->where($identity)->update([
                    'value' => min((int) $target['value'], (int) $legacyRow['value']),
                ]);
            }
        }

        $this->db->table($table)->where('module', '--MENU--')->delete();
    }
}
