<?php

namespace Modules\Store\Infrastructure;

use CodeIgniter\Database\BaseConnection;
use RuntimeException;
use Throwable;

/** Atomic VP/DP charging, durable order history and idempotent refunds. */
final class StoreOrderRepository
{
    public function __construct(private readonly BaseConnection $database)
    {
    }

    /** @return array{vp: int, dp: int} */
    public function points(int $accountId): array
    {
        $row = $this->database->table('account_data')
            ->select('vp, dp')
            ->where('id', $accountId)
            ->limit(1)
            ->get()
            ->getRowArray();

        return [
            'vp' => max(0, (int) ($row['vp'] ?? 0)),
            'dp' => max(0, (int) ($row['dp'] ?? 0)),
        ];
    }

    /** @param list<array<string, mixed>> $cart */
    public function charge(
        int $accountId,
        string $accountName,
        string $reference,
        int $vp,
        int $dp,
        array $cart,
    ): int {
        if (
            $accountId <= 0
            || preg_match('/^[a-f0-9]{64}$/D', $reference) !== 1
            || $vp < 0
            || $dp < 0
        ) {
            throw new RuntimeException('The store charge input is invalid.');
        }
        if (!$this->database->transBegin()) {
            throw new RuntimeException('The store charge transaction could not start.');
        }
        try {
            $existing = $this->database->table('store_orders')
                ->select('id')
                ->where('request_key', $reference)
                ->limit(1)
                ->get()
                ->getRowArray();
            if (is_array($existing)) {
                $this->database->transRollback();

                return 0;
            }

            $account = $this->database->query(
                'SELECT vp, dp FROM ' . $this->database->protectIdentifiers('account_data')
                    . ' WHERE id = ? FOR UPDATE',
                [$accountId],
            )->getRowArray();
            if (!is_array($account)) {
                throw new RuntimeException('The CMS account profile does not exist.');
            }
            if ((int) $account['vp'] < $vp || (int) $account['dp'] < $dp) {
                throw new RuntimeException('INSUFFICIENT_POINTS');
            }

            $now = gmdate('Y-m-d H:i:s');
            $inserted = $this->database->table('store_orders')->insert([
                'request_key' => $reference,
                'account_id' => $accountId,
                'account_name' => mb_strcut(trim($accountName), 0, 32, 'UTF-8'),
                'vp_cost' => $vp,
                'dp_cost' => $dp,
                'cart' => json_encode($cart, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'delivery_log' => null,
                'status' => 'processing',
                'failure_reason' => null,
                'refunded_by' => null,
                'created_at' => $now,
                'completed_at' => null,
                'refunded_at' => null,
            ]);
            if (!$inserted) {
                throw new RuntimeException('The store order could not be recorded.');
            }
            $id = (int) $this->database->insertID();
            $charged = true;
            if ($vp > 0 || $dp > 0) {
                $charged = $this->database->query(
                    'UPDATE ' . $this->database->protectIdentifiers('account_data')
                        . ' SET vp = COALESCE(vp, 0) - ?, dp = COALESCE(dp, 0) - ?'
                        . ' WHERE id = ? AND COALESCE(vp, 0) >= ? AND COALESCE(dp, 0) >= ?',
                    [$vp, $dp, $accountId, $vp, $dp],
                ) !== false && $this->database->affectedRows() === 1;
            }
            if ($id <= 0 || !$charged) {
                throw new RuntimeException('The store points could not be charged.');
            }
            if (!$this->database->transComplete()) {
                throw new RuntimeException('The store charge transaction was rolled back.');
            }

            return $id;
        } catch (Throwable $exception) {
            $this->database->transRollback();
            if ($this->requestKeyExists($reference)) {
                return 0;
            }
            throw $exception;
        }
    }

    /** @param list<array<string, mixed>> $deliveryLog */
    public function delivered(int $id, array $deliveryLog): void
    {
        $updated = $this->database->table('store_orders')->where('id', $id)->where('status', 'processing')->update([
            'status' => 'delivered',
            'delivery_log' => json_encode($deliveryLog, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'completed_at' => gmdate('Y-m-d H:i:s'),
        ]);
        if (!$updated || $this->database->affectedRows() !== 1) {
            throw new RuntimeException('The delivered store order could not be finalized.');
        }
    }

    /** @param list<array<string, mixed>> $deliveryLog */
    public function failed(int $id, array $deliveryLog, string $reason): void
    {
        $updated = $this->database->table('store_orders')->where('id', $id)->where('status', 'processing')->update([
            'status' => $deliveryLog === [] ? 'failed' : 'partial',
            'delivery_log' => json_encode($deliveryLog, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'failure_reason' => mb_substr($reason, 0, 1000),
            'completed_at' => gmdate('Y-m-d H:i:s'),
        ]);
        if (!$updated || $this->database->affectedRows() !== 1) {
            throw new RuntimeException('The failed store order could not be finalized.');
        }
    }

    /** @return list<array<string, mixed>> */
    public function administration(int $limit, int $offset, string $search, string $status): array
    {
        $builder = $this->database->table('store_orders')->orderBy('id', 'DESC');
        if ($search !== '') {
            if (ctype_digit($search)) {
                $builder->groupStart()->where('id', (int) $search)->orWhere('account_id', (int) $search)->groupEnd();
            } else {
                $builder->like('account_name', $search, 'both', true, true);
            }
        }
        if ($status !== '') {
            $builder->where('status', $status);
        }

        return $builder->limit($limit, $offset)->get()->getResultArray();
    }

    public function administrationCount(string $search, string $status): int
    {
        $builder = $this->database->table('store_orders');
        if ($search !== '') {
            if (ctype_digit($search)) {
                $builder->groupStart()->where('id', (int) $search)->orWhere('account_id', (int) $search)->groupEnd();
            } else {
                $builder->like('account_name', $search, 'both', true, true);
            }
        }
        if ($status !== '') {
            $builder->where('status', $status);
        }

        return $builder->countAllResults();
    }

    public function refund(int $orderId, int $administratorId): bool
    {
        if (!$this->database->transBegin()) {
            throw new RuntimeException('The store refund transaction could not start.');
        }
        try {
            $order = $this->database->query(
                'SELECT * FROM ' . $this->database->protectIdentifiers('store_orders')
                    . ' WHERE id = ? FOR UPDATE',
                [$orderId],
            )->getRowArray();
            if (!is_array($order) || $order['status'] !== 'failed') {
                $this->database->transRollback();

                return false;
            }

            $vp = (int) $order['vp_cost'];
            $dp = (int) $order['dp_cost'];
            $credited = true;
            if ($vp > 0 || $dp > 0) {
                $credited = $this->database->query(
                    'UPDATE ' . $this->database->protectIdentifiers('account_data')
                        . ' SET vp = COALESCE(vp, 0) + ?, dp = COALESCE(dp, 0) + ? WHERE id = ?',
                    [$vp, $dp, (int) $order['account_id']],
                ) !== false && $this->database->affectedRows() === 1;
            }
            if (!$credited) {
                throw new RuntimeException('The account for this order no longer exists.');
            }
            $updated = $this->database->table('store_orders')->where('id', $orderId)->where('status', 'failed')->update([
                'status' => 'refunded',
                'refunded_by' => $administratorId,
                'refunded_at' => gmdate('Y-m-d H:i:s'),
            ]);
            if (!$updated || $this->database->affectedRows() !== 1 || !$this->database->transComplete()) {
                throw new RuntimeException('The store refund transaction was rolled back.');
            }

            return true;
        } catch (Throwable $exception) {
            $this->database->transRollback();
            throw $exception;
        }
    }

    private function requestKeyExists(string $reference): bool
    {
        return $this->database->table('store_orders')
            ->where('request_key', $reference)
            ->limit(1)
            ->countAllResults() === 1;
    }
}
