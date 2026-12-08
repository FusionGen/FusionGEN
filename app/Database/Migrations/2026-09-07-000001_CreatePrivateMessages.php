<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Adds private conversations and their permission-aware UCP entry. */
final class CreatePrivateMessages extends Migration
{
    public function up(): void
    {
        $this->ensureNicknameIndex();

        if (!$this->db->tableExists('private_message')) {
            $this->forge->addField([
                'id' => [
                    'type' => 'INT',
                    'constraint' => 10,
                    'unsigned' => true,
                    'auto_increment' => true,
                ],
                'user_id' => ['type' => 'INT', 'constraint' => 11],
                'sender_id' => ['type' => 'INT', 'constraint' => 11],
                'title' => ['type' => 'VARCHAR', 'constraint' => 50],
                'message' => ['type' => 'TEXT'],
                'time' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
                'read' => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 0],
                'deleted_user' => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 0],
                'deleted_sender' => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 0],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['user_id', 'deleted_user', 'time', 'id']);
            $this->forge->addKey(['sender_id', 'deleted_sender', 'time', 'id']);
            $this->forge->addKey(['sender_id', 'user_id', 'time', 'id']);
            $this->forge->addForeignKey(
                'user_id',
                'account_data',
                'id',
                'CASCADE',
                'CASCADE',
                'private_message_recipient',
            );
            $this->forge->addForeignKey(
                'sender_id',
                'account_data',
                'id',
                'CASCADE',
                'CASCADE',
                'private_message_sender',
            );
            $this->forge->createTable('private_message', true);
        }

        $this->addNavigation();
    }

    private function ensureNicknameIndex(): void
    {
        if (!$this->db->tableExists('account_data')) {
            return;
        }
        foreach ($this->db->getIndexData('account_data') as $index) {
            if (($index->fields ?? null) === ['nickname']) {
                return;
            }
        }

        $this->forge->addKey('nickname', false, false, 'account_data_nickname');
        $this->forge->processIndexes('account_data');
    }

    public function down(): void
    {
        if ($this->db->tableExists('menu_ucp')) {
            $this->db->table('menu_ucp')
                ->where('link', 'messages')
                ->where('permissionModule', 'messages')
                ->delete();
        }
        $this->forge->dropTable('private_message', true);
    }

    private function addNavigation(): void
    {
        if (!$this->db->tableExists('menu_ucp')) {
            return;
        }
        if ($this->db->table('menu_ucp')
            ->where('link', 'messages')
            ->countAllResults() > 0) {
            return;
        }

        $maximum = $this->db->table('menu_ucp')
            ->selectMax('order', 'maximum')
            ->where('group', 1)
            ->get()
            ->getRowArray();
        $this->db->table('menu_ucp')->insert([
            'name' => json_encode([
                'en' => 'Private messages',
                'fr' => 'Messages privés',
                'es' => 'Mensajes privados',
                'ro' => 'Mesaje private',
                'de' => 'Private Nachrichten',
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'description' => json_encode([
                'en' => 'Read and send private messages.',
                'fr' => 'Lire et envoyer des messages privés.',
                'es' => 'Lee y envía mensajes privados.',
                'ro' => 'Citește și trimite mesaje private.',
                'de' => 'Private Nachrichten lesen und senden.',
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'link' => 'messages',
            'icon' => 'envelope',
            'order' => max(0, (int) ($maximum['maximum'] ?? 0)) + 1,
            'group' => 1,
            'permission' => 'view',
            'permissionModule' => 'messages',
            'enabled' => 1,
        ]);
    }
}
