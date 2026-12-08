<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Replaces the lossy CI3 order log with an auditable, idempotent store ledger. */
final class CreateStoreOrders extends Migration
{
    public function up(): void
    {
        $this->normalizeStorePermissions();
        if (!$this->db->tableExists('store_orders')) {
            $this->createOrders();
        }
        if (!$this->db->tableExists('order_log')) {
            return;
        }

        foreach ($this->db->table('order_log')->orderBy('id', 'ASC')->get()->getResultArray() as $row) {
            $reference = hash('sha256', 'legacy-store-order:' . (string) ($row['id'] ?? '0'));
            if ($this->db->table('store_orders')->where('request_key', $reference)->countAllResults() > 0) {
                continue;
            }
            $timestamp = max(1, (int) ($row['timestamp'] ?? time()));
            $createdAt = gmdate('Y-m-d H:i:s', $timestamp);
            $cart = trim((string) ($row['cart'] ?? ''));
            if (!is_array(json_decode($cart, true))) {
                $cart = '[]';
            }
            $completed = (int) ($row['completed'] ?? 0) === 1;
            $this->db->table('store_orders')->insert([
                'request_key' => $reference,
                'account_id' => max(0, (int) ($row['user_id'] ?? 0)),
                'account_name' => null,
                'vp_cost' => max(0, (int) ($row['vp_cost'] ?? 0)),
                'dp_cost' => max(0, (int) ($row['dp_cost'] ?? 0)),
                'cart' => $cart,
                'delivery_log' => null,
                'status' => $completed ? 'delivered' : 'failed',
                'failure_reason' => $completed ? null : 'Imported incomplete CI3 order',
                'refunded_by' => null,
                'created_at' => $createdAt,
                'completed_at' => $createdAt,
                'refunded_at' => null,
            ]);
        }

        $this->forge->dropTable('order_log', true);
    }

    public function down(): void
    {
        // Store orders are financial records and are deliberately never deleted by rollback.
    }

    private function createOrders(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'request_key' => ['type' => 'CHAR', 'constraint' => 64],
            'account_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'account_name' => ['type' => 'VARCHAR', 'constraint' => 32, 'null' => true],
            'vp_cost' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 0],
            'dp_cost' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 0],
            'cart' => ['type' => 'LONGTEXT'],
            'delivery_log' => ['type' => 'LONGTEXT', 'null' => true],
            'status' => ['type' => 'VARCHAR', 'constraint' => 16, 'default' => 'processing'],
            'failure_reason' => ['type' => 'VARCHAR', 'constraint' => 1000, 'null' => true],
            'refunded_by' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME'],
            'completed_at' => ['type' => 'DATETIME', 'null' => true],
            'refunded_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('request_key', false, true, 'store_orders_request');
        $this->forge->addKey(['account_id', 'created_at'], false, false, 'store_orders_account_created');
        $this->forge->addKey(['status', 'created_at'], false, false, 'store_orders_status_created');
        $this->forge->createTable('store_orders', true, [
            'ENGINE' => 'InnoDB',
            'DEFAULT CHARACTER SET' => 'utf8mb4',
            'COLLATE' => 'utf8mb4_unicode_ci',
        ]);
    }

    private function normalizeStorePermissions(): void
    {
        $mapping = [
            'canViewOrders' => 'view_orders',
            'canRefundOrders' => 'refund_orders',
            'canViewItems' => 'view_items',
            'canAddItems' => 'add_items',
            'canRemoveItems' => 'remove_items',
            'canEditItems' => 'edit_items',
            'canAddGroups' => 'add_groups',
            'canRemoveGroups' => 'remove_groups',
            'canEditGroups' => 'edit_groups',
        ];
        foreach ([
            'acl_account_permissions' => ['account_id', 'module'],
            'acl_roles_permissions' => ['role_name', 'module'],
        ] as $table => $identityFields) {
            if (!$this->db->tableExists($table)) {
                continue;
            }
            foreach ($mapping as $legacy => $native) {
                foreach ($this->db->table($table)
                    ->where('module', 'store')
                    ->where('permission_name', $legacy)
                    ->get()
                    ->getResultArray() as $row) {
                    $identity = ['module' => 'store', 'permission_name' => $native];
                    foreach ($identityFields as $field) {
                        $identity[$field] = $row[$field];
                    }
                    $existing = $this->db->table($table)->where($identity)->get()->getRowArray();
                    if (is_array($existing)) {
                        $this->db->table($table)->where($identity)->update([
                            'value' => min((int) $existing['value'], (int) $row['value']),
                        ]);
                    } else {
                        $this->db->table($table)->insert($identity + ['value' => (int) $row['value']]);
                    }
                }
                $this->db->table($table)
                    ->where('module', 'store')
                    ->where('permission_name', $legacy)
                    ->delete();
            }
        }
    }
}
