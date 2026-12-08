<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Preserves existing ACL records while allowing an account to hold module-specific roles and permissions. */
final class NormalizeFusionGenAclKeys extends Migration
{
    public function up(): void
    {
        $this->replacePrimaryKey('acl_account_permissions', ['account_id', 'permission_name', 'module']);
        $this->replacePrimaryKey('acl_account_roles', ['account_id', 'role_name', 'module']);
    }

    public function down(): void
    {
        // Downgrading would discard valid module-specific ACL assignments.
    }

    /** @param list<string> $fields */
    private function replacePrimaryKey(string $table, array $fields): void
    {
        if (!$this->db->tableExists($table)) {
            return;
        }

        $this->forge->dropPrimaryKey($table);
        $this->forge->addPrimaryKey($fields);
        $this->forge->processIndexes($table);
    }
}
