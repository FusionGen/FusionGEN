<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Stores short-lived, privacy-preserving presence instead of parsing sessions. */
final class CreateVisitorPresence extends Migration
{
    public function up(): void
    {
        if ($this->db->tableExists('fg_visitor_presence')) {
            return;
        }

        $this->forge->addField([
            'session_key' => ['type' => 'CHAR', 'constraint' => 64],
            'account_id' => ['type' => 'INT', 'null' => true],
            'last_seen' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
        ]);
        $this->forge->addKey('session_key', true);
        $this->forge->addKey('last_seen');
        $this->forge->addKey(['account_id', 'last_seen']);
        $this->forge->createTable('fg_visitor_presence', true, [
            'ENGINE' => 'InnoDB',
            'DEFAULT CHARACTER SET' => 'ascii',
            'COLLATE' => 'ascii_bin',
        ]);

        if ($this->db->tableExists('account_data')) {
            $this->db->query(
                'ALTER TABLE fg_visitor_presence '
                . 'ADD CONSTRAINT fg_visitor_presence_account_fk '
                . 'FOREIGN KEY (account_id) REFERENCES account_data (id) '
                . 'ON DELETE SET NULL ON UPDATE CASCADE',
            );
        }
    }

    public function down(): void
    {
        // Presence data is harmless and retained to keep rollbacks non-destructive.
    }
}
