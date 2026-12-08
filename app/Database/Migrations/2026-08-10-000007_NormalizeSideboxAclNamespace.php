<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Converts the CI3-only --SIDEBOX-- ACL marker while preserving every assignment. */
final class NormalizeSideboxAclNamespace extends Migration
{
    public function up(): void
    {
        foreach (['acl_roles', 'acl_roles_permissions', 'acl_group_roles', 'acl_account_roles', 'acl_account_permissions'] as $table) {
            if ($this->db->tableExists($table)) {
                $this->db->table($table)->where('module', '--SIDEBOX--')->update(['module' => 'sidebox']);
            }
        }
    }

    public function down(): void
    {
        // A downgrade would reintroduce a CI3-only ACL namespace.
    }
}
