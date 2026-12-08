<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Creates the gateway-neutral donation ledger and imports the legacy PayPal log once. */
final class CreateDonations extends Migration
{
    public function up(): void
    {
        $this->normalizeDonatePermissions();

        if (!$this->db->tableExists('donations')) {
            $this->createDonationsTable();
        }

        if (!$this->db->tableExists('paypal_logs')) {
            return;
        }

        $legacyRows = [];
        foreach ($this->db->table('paypal_logs')->orderBy('id', 'ASC')->get()->getResultArray() as $row) {
            $legacyRows[(string) $row['payment_id']] = $row;
        }
        foreach ($legacyRows as $row) {
            $alreadyImported = $this->db->table('donations')
                ->where('gateway', 'paypal')
                ->where('gateway_order_id', (string) $row['payment_id'])
                ->countAllResults() > 0;
            if ($alreadyImported) {
                continue;
            }
            $createdAt = isset($row['create_time']) && (int) $row['create_time'] > 0
                ? gmdate('Y-m-d H:i:s', (int) $row['create_time'])
                : gmdate('Y-m-d H:i:s');
            $status = match ((int) ($row['status'] ?? 0)) {
                1 => 'confirmed',
                2 => 'cancelled',
                3 => 'failed',
                default => 'pending',
            };
            $transactionId = trim((string) ($row['transactions_code'] ?? ''));
            if (
                $transactionId !== ''
                && $this->db->table('donations')
                    ->where('gateway', 'paypal')
                    ->where('gateway_transaction_id', $transactionId)
                    ->countAllResults() > 0
            ) {
                $transactionId = '';
            }
            $payerEmail = trim((string) ($row['payer_email'] ?? ''));
            $error = trim((string) ($row['error'] ?? ''));
            $currency = strtoupper(substr(trim((string) ($row['currency'] ?? '')), 0, 3));
            if (preg_match('/^[A-Z]{3}$/', $currency) !== 1) {
                $currency = 'USD';
            }

            $this->db->table('donations')->insert([
                'reference' => hash(
                    'sha256',
                    'paypal-legacy:' . (string) $row['id'] . ':' . (string) ($row['hash'] ?? ''),
                ),
                'gateway' => 'paypal',
                'gateway_order_id' => (string) $row['payment_id'],
                'gateway_transaction_id' => $transactionId === '' ? null : $transactionId,
                'package_id' => null,
                'account_id' => (int) $row['user_id'],
                'amount_minor' => $this->minorUnits((string) ($row['total'] ?? '0')),
                'currency' => $currency,
                'points' => max(0, (int) ($row['points'] ?? 0)),
                'status' => $status,
                'payer_email' => $payerEmail === '' ? null : substr($payerEmail, 0, 254),
                'failure_reason' => $error === '' ? null : substr($error, 0, 1000),
                'confirmation_source' => $status === 'confirmed' ? 'legacy' : null,
                'completed_by' => null,
                'confirmed_at' => $status === 'confirmed' ? $createdAt : null,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
        }

        $this->forge->dropTable('paypal_logs', true);
    }

    public function down(): void
    {
        // Donation history is financial data and is deliberately never deleted by a rollback.
    }

    private function createDonationsTable(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'reference' => ['type' => 'CHAR', 'constraint' => 64],
            'gateway' => ['type' => 'VARCHAR', 'constraint' => 32],
            'gateway_order_id' => ['type' => 'VARCHAR', 'constraint' => 191, 'null' => true],
            'gateway_transaction_id' => ['type' => 'VARCHAR', 'constraint' => 191, 'null' => true],
            'package_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'account_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'amount_minor' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'currency' => ['type' => 'CHAR', 'constraint' => 3],
            'points' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'status' => ['type' => 'VARCHAR', 'constraint' => 16, 'default' => 'pending'],
            'payer_email' => ['type' => 'VARCHAR', 'constraint' => 254, 'null' => true],
            'failure_reason' => ['type' => 'VARCHAR', 'constraint' => 1000, 'null' => true],
            'confirmation_source' => ['type' => 'VARCHAR', 'constraint' => 16, 'null' => true],
            'completed_by' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
            'confirmed_at' => ['type' => 'DATETIME', 'null' => true],
            'created_at' => ['type' => 'DATETIME'],
            'updated_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('reference', false, true, 'donations_reference');
        $this->forge->addKey(['gateway', 'gateway_order_id'], false, true, 'donations_gateway_order');
        $this->forge->addKey(['gateway', 'gateway_transaction_id'], false, true, 'donations_gateway_transaction');
        $this->forge->addKey(['account_id', 'created_at'], false, false, 'donations_account_created');
        $this->forge->addKey(['status', 'created_at'], false, false, 'donations_status_created');
        $this->forge->createTable('donations', true, [
            'ENGINE' => 'InnoDB',
            'DEFAULT CHARACTER SET' => 'utf8mb4',
            'COLLATE' => 'utf8mb4_unicode_ci',
        ]);
    }

    private function minorUnits(string $amount): int
    {
        $amount = trim($amount);
        if (preg_match('/^\d+(?:\.\d{1,2})?$/', $amount) !== 1) {
            return 0;
        }

        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }

    private function normalizeDonatePermissions(): void
    {
        $tables = [
            'acl_account_permissions' => ['account_id', 'module'],
            'acl_roles_permissions' => ['role_name', 'module'],
        ];
        foreach ($tables as $table => $identityFields) {
            if (!$this->db->tableExists($table)) {
                continue;
            }
            $legacyRows = $this->db->table($table)
                ->where('module', 'donate')
                ->where('permission_name', 'viewAdmin')
                ->get()
                ->getResultArray();
            foreach ($legacyRows as $legacy) {
                $identity = ['module' => 'donate', 'permission_name' => 'view_admin'];
                foreach ($identityFields as $field) {
                    $identity[$field] = $legacy[$field];
                }
                $current = $this->db->table($table)->where($identity)->get()->getRowArray();
                if (is_array($current)) {
                    $this->db->table($table)->where($identity)->update([
                        'value' => min((int) $current['value'], (int) $legacy['value']),
                    ]);
                } else {
                    $this->db->table($table)->insert($identity + ['value' => (int) $legacy['value']]);
                }
            }
            $this->db->table($table)
                ->where('module', 'donate')
                ->where('permission_name', 'viewAdmin')
                ->delete();

            $administrators = $this->db->table($table)
                ->where('module', 'donate')
                ->where('permission_name', 'view_admin')
                ->get()
                ->getResultArray();
            foreach ($administrators as $administrator) {
                foreach (['manage_packages', 'complete_manually'] as $permission) {
                    $identity = ['module' => 'donate', 'permission_name' => $permission];
                    foreach ($identityFields as $field) {
                        $identity[$field] = $administrator[$field];
                    }
                    if ($this->db->table($table)->where($identity)->countAllResults() === 0) {
                        $this->db->table($table)->insert($identity + [
                            'value' => (int) $administrator['value'],
                        ]);
                    }
                }
            }
        }
    }
}
