<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Invalidates legacy reset links and enforces unique token ownership. */
final class HardenPasswordRecoveryTokens extends Migration
{
    public function up(): void
    {
        if (!$this->db->tableExists('password_recovery_key')) {
            return;
        }

        // Reset links are short-lived credentials. Clearing them avoids carrying
        // duplicate or legacy token formats into the new uniqueness guarantees.
        $this->db->table('password_recovery_key')->emptyTable();

        if ($this->hasIndex('password_recovery_key', 'fg_recovery_key')) {
            $this->forge->dropKey('password_recovery_key', 'fg_recovery_key');
        }
        $this->forge->addUniqueKey('recoverykey', 'fg_recovery_key');
        if (!$this->hasIndex('password_recovery_key', 'fg_recovery_email')) {
            $this->forge->addUniqueKey('email', 'fg_recovery_email');
        }
        $this->forge->processIndexes('password_recovery_key');
    }

    public function down(): void
    {
        if (!$this->db->tableExists('password_recovery_key')) {
            return;
        }

        if ($this->hasIndex('password_recovery_key', 'fg_recovery_email')) {
            $this->forge->dropKey('password_recovery_key', 'fg_recovery_email');
        }
        if ($this->hasIndex('password_recovery_key', 'fg_recovery_key')) {
            $this->forge->dropKey('password_recovery_key', 'fg_recovery_key');
        }
        $this->forge->addKey('recoverykey', false, false, 'fg_recovery_key');
        $this->forge->processIndexes('password_recovery_key');
    }

    private function hasIndex(string $table, string $name): bool
    {
        foreach (array_keys($this->db->getIndexData($table)) as $index) {
            if (strcasecmp((string) $index, $name) === 0) {
                return true;
            }
        }

        return false;
    }
}
