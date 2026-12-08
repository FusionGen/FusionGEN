<?php

namespace Modules\Donate\Infrastructure;

use CodeIgniter\Cache\CacheInterface;
use CodeIgniter\Database\BaseConnection;
use Modules\Donate\Domain\DonationPackage;
use Modules\Donate\Domain\GatewayCapture;
use RuntimeException;

/** Gateway-neutral financial ledger with atomic, idempotent point crediting. */
final class DonationRepository
{
    public function __construct(
        private readonly BaseConnection $database,
        private readonly CacheInterface $cache,
    ) {
    }

    public function createPending(
        string $reference,
        string $gateway,
        DonationPackage $package,
        int $accountId,
        string $currency,
    ): int {
        if (
            preg_match('/^[a-f0-9]{64}$/D', $reference) !== 1
            || preg_match('/^[a-z][a-z0-9_-]{0,31}$/D', $gateway) !== 1
            || $package->id <= 0
            || $package->amountMinor <= 0
            || $package->points <= 0
            || $accountId <= 0
            || preg_match('/^[A-Z]{3}$/D', $currency) !== 1
        ) {
            throw new RuntimeException('Donation identity is invalid.');
        }
        $now = gmdate('Y-m-d H:i:s');
        $inserted = $this->database->table('donations')->insert([
            'reference' => $reference,
            'gateway' => $gateway,
            'gateway_order_id' => null,
            'gateway_transaction_id' => null,
            'package_id' => $package->id,
            'account_id' => $accountId,
            'amount_minor' => $package->amountMinor,
            'currency' => $currency,
            'points' => $package->points,
            'status' => 'pending',
            'payer_email' => null,
            'failure_reason' => null,
            'confirmation_source' => null,
            'completed_by' => null,
            'confirmed_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        if (!$inserted) {
            throw new RuntimeException('The pending donation could not be created.');
        }

        $id = (int) $this->database->insertID();
        if ($id <= 0) {
            throw new RuntimeException('The pending donation ID is invalid.');
        }

        return $id;
    }

    public function attachOrder(int $id, string $orderId): void
    {
        if ($id <= 0 || preg_match('/^[A-Za-z0-9._-]{1,191}$/D', $orderId) !== 1) {
            throw new RuntimeException('The donation order is invalid.');
        }

        $this->database->table('donations')
            ->where('id', $id)
            ->where('status', 'pending')
            ->where('gateway_order_id', null)
            ->update([
                'gateway_order_id' => $orderId,
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ]);
        if ($this->database->affectedRows() !== 1) {
            throw new RuntimeException('The donation order could not be attached.');
        }
    }

    /** @return array<string, mixed>|null */
    public function forAccount(string $reference, int $accountId): ?array
    {
        if ($accountId <= 0 || preg_match('/^[a-f0-9]{64}$/', $reference) !== 1) {
            return null;
        }

        return $this->row([
            'reference' => $reference,
            'account_id' => $accountId,
        ]);
    }

    public function cancel(string $gateway, string $reference, int $accountId, string $orderId): bool
    {
        $this->database->table('donations')
            ->where('gateway', $gateway)
            ->where('reference', $reference)
            ->where('account_id', $accountId)
            ->where('gateway_order_id', $orderId)
            ->where('status', 'pending')
            ->update([
                'status' => 'cancelled',
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ]);

        return $this->database->affectedRows() === 1;
    }

    public function fail(int $id, string $reason): void
    {
        $this->database->table('donations')
            ->where('id', $id)
            ->where('status', 'pending')
            ->update([
                'status' => 'failed',
                'failure_reason' => mb_substr($reason, 0, 1000),
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ]);
    }

    public function confirmCapture(
        string $gateway,
        GatewayCapture $capture,
        string $source = 'gateway',
    ): bool {
        if (
            preg_match('/^[a-z][a-z0-9_-]{0,31}$/D', $gateway) !== 1
            || preg_match('/^[A-Za-z0-9._-]{1,191}$/D', $capture->orderId) !== 1
            || preg_match('/^[A-Za-z0-9._-]{1,191}$/D', $capture->transactionId) !== 1
            || $capture->amountMinor <= 0
            || preg_match('/^[A-Z]{3}$/D', $capture->currency) !== 1
            || ($capture->payerEmail !== null
                && (strlen($capture->payerEmail) > 254
                    || filter_var($capture->payerEmail, FILTER_VALIDATE_EMAIL) === false))
            || !in_array($source, ['gateway', 'webhook'], true)
            || ($capture->reference === '' && $source !== 'webhook')
            || ($capture->reference !== '' && preg_match('/^[a-f0-9]{64}$/D', $capture->reference) !== 1)
        ) {
            throw new RuntimeException('The gateway capture is invalid.');
        }

        return $this->confirm(
            0,
            $capture->transactionId,
            $capture->payerEmail,
            $source,
            null,
            $gateway,
            $capture,
        );
    }

    public function confirmManually(int $id, int $administratorId): bool
    {
        if ($id <= 0 || $administratorId <= 0) {
            return false;
        }

        return $this->confirm($id, null, null, 'admin', $administratorId, null, null);
    }

    /** @return list<array<string, mixed>> */
    public function administration(int $limit, int $offset, string $search = ''): array
    {
        $builder = $this->filteredAdministrationQuery($search);

        return $builder->orderBy('id', 'DESC')
            ->limit(max(1, min($limit, 100)), max(0, $offset))
            ->get()
            ->getResultArray();
    }

    public function administrationCount(string $search = ''): int
    {
        return $this->filteredAdministrationQuery($search)->countAllResults();
    }

    /** @return array<string, mixed>|null */
    private function row(array $where): ?array
    {
        $query = $this->database->table('donations')->where($where)->limit(1)->get()->getRowArray();

        return is_array($query) ? $query : null;
    }

    private function confirm(
        int $id,
        ?string $transactionId,
        ?string $payerEmail,
        string $source,
        ?int $completedBy,
        ?string $gateway,
        ?GatewayCapture $capture,
    ): bool {
        $this->database->transException(true)->transStart();
        try {
            $table = $this->database->protectIdentifiers('donations');
            $row = $capture === null
                ? $this->database->query(
                    'SELECT * FROM ' . $table . ' WHERE id = ? FOR UPDATE',
                    [$id],
                )->getRowArray()
                : $this->database->query(
                    'SELECT * FROM ' . $table . ' WHERE gateway = ? AND gateway_order_id = ? FOR UPDATE',
                    [$gateway, $capture->orderId],
                )->getRowArray();
            if (!is_array($row)) {
                throw new RuntimeException('Donation does not exist.');
            }
            if ($capture !== null) {
                $this->assertCaptureMatches($row, $capture);
            }
            if ((string) $row['status'] === 'confirmed') {
                if (
                    $capture !== null
                    && (!is_string($row['gateway_transaction_id'])
                        || !hash_equals($row['gateway_transaction_id'], $capture->transactionId))
                ) {
                    throw new RuntimeException('The donation was confirmed by a different transaction.');
                }
                $this->database->transComplete();

                return true;
            }
            $confirmable = $source === 'admin'
                ? ['pending', 'failed']
                : ['pending', 'failed', 'cancelled'];
            if (!in_array((string) $row['status'], $confirmable, true)) {
                throw new RuntimeException('Donation cannot be confirmed in its current state.');
            }

            $this->database->query(
                'UPDATE ' . $this->database->protectIdentifiers('account_data')
                . ' SET dp = COALESCE(dp, 0) + ? WHERE id = ?',
                [(int) $row['points'], (int) $row['account_id']],
            );
            if ($this->database->affectedRows() !== 1) {
                throw new RuntimeException('Donation account data does not exist.');
            }

            $month = gmdate('Y-m');
            $wholeAmount = intdiv((int) $row['amount_minor'], 100);
            $this->database->query(
                'INSERT INTO ' . $this->database->protectIdentifiers('monthly_income')
                . ' (month, amount) VALUES (?, ?) ON DUPLICATE KEY UPDATE '
                . 'amount = COALESCE(amount, 0) + VALUES(amount)',
                [$month, $wholeAmount],
            );

            $now = gmdate('Y-m-d H:i:s');
            $updated = $this->database->table('donations')
                ->where('id', (int) $row['id'])
                ->where('status', (string) $row['status'])
                ->update([
                    'gateway_transaction_id' => $transactionId,
                    'payer_email' => $payerEmail,
                    'status' => 'confirmed',
                    'failure_reason' => null,
                    'confirmation_source' => $source,
                    'completed_by' => $completedBy,
                    'confirmed_at' => $now,
                    'updated_at' => $now,
                ]);
            if (!$updated || $this->database->affectedRows() !== 1) {
                throw new RuntimeException('Donation confirmation state changed unexpectedly.');
            }
            $this->database->transComplete();
        } catch (\Throwable $exception) {
            $this->database->transRollback();
            throw $exception;
        }
        if (!$this->database->transStatus()) {
            throw new RuntimeException('Donation confirmation transaction failed.');
        }

        $this->cache->delete('sidebox_donation_goal_' . $month);

        return true;
    }

    /** @param array<string, mixed> $row */
    private function assertCaptureMatches(array $row, GatewayCapture $capture): void
    {
        if (
            ($capture->reference !== '' && !hash_equals((string) $row['reference'], $capture->reference))
            || (int) $row['amount_minor'] !== $capture->amountMinor
            || !hash_equals((string) $row['currency'], $capture->currency)
        ) {
            throw new RuntimeException('The gateway capture does not match the donation.');
        }
    }

    private function filteredAdministrationQuery(string $search): \CodeIgniter\Database\BaseBuilder
    {
        $builder = $this->database->table('donations');
        $search = trim($search);
        if ($search === '') {
            return $builder;
        }
        $builder->groupStart()
            ->like('reference', $search, 'both', null, true)
            ->orLike('gateway_order_id', $search, 'both', null, true)
            ->orLike('gateway_transaction_id', $search, 'both', null, true)
            ->orLike('payer_email', $search, 'both', null, true);
        if (ctype_digit($search) && (int) $search > 0) {
            $builder->orWhere('account_id', (int) $search);
        }
        $builder->groupEnd();

        return $builder;
    }
}
