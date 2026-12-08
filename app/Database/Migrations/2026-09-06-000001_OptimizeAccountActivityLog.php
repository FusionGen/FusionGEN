<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Adds the bounded account activity lookup index to the shared audit log. */
final class OptimizeAccountActivityLog extends Migration
{
    private const INDEX = 'account_activity';

    public function up(): void
    {
        if (!$this->db->tableExists('logs') || $this->hasIndex()) {
            return;
        }

        $table = $this->db->protectIdentifiers($this->db->prefixTable('logs'));
        $this->db->query(
            'ALTER TABLE ' . $table . ' ADD INDEX ' . self::INDEX
            . ' (module(32), type(32), user_id, status, time, id)',
        );
    }

    public function down(): void
    {
        if (!$this->db->tableExists('logs') || !$this->hasIndex()) {
            return;
        }

        $table = $this->db->protectIdentifiers($this->db->prefixTable('logs'));
        $this->db->query(
            'ALTER TABLE ' . $table . ' DROP INDEX ' . self::INDEX,
        );
    }

    private function hasIndex(): bool
    {
        return array_key_exists(self::INDEX, $this->db->getIndexData('logs'));
    }
}
