<?php

declare(strict_types=1);

namespace FusionGen\Administration;

use CodeIgniter\Database\BaseConnection;
use RuntimeException;
use Throwable;

final class AdminPinRateLimiter
{
    public function __construct(
        private readonly BaseConnection $database,
        private readonly string $secret,
        private readonly int $maximumAttempts,
        private readonly int $lockSeconds,
    ) {
        if (strlen($secret) < 32 || $maximumAttempts < 1 || $lockSeconds < 1) {
            throw new RuntimeException('The ACP PIN rate limiter is invalid.');
        }
    }

    public function secondsBlocked(int $realmId, int $accountId, string $ip): int
    {
        if ($realmId <= 0 || $accountId <= 0) {
            return $this->lockSeconds;
        }

        try {
            $rows = $this->database->table('fg_admin_pin_attempts')
                ->select('locked_until')
                ->where('realm_id', $realmId)
                ->where('account_id', $accountId)
                ->whereIn('ip_hash', $this->scopeHashes($realmId, $accountId, $ip))
                ->get()
                ->getResultArray();
        } catch (Throwable $exception) {
            log_message('error', 'ACP PIN rate limit lookup failed: {type}', [
                'type' => $exception::class,
            ]);

            return $this->lockSeconds;
        }

        $blockedUntil = 0;
        foreach ($rows as $row) {
            $blockedUntil = max($blockedUntil, (int) ($row['locked_until'] ?? 0));
        }

        return max(0, $blockedUntil - time());
    }

    public function recordFailure(int $realmId, int $accountId, string $ip): void
    {
        if ($realmId <= 0 || $accountId <= 0) {
            throw new RuntimeException('The ACP PIN rate limit identity is invalid.');
        }

        $now = time();
        $blockedUntil = $now + $this->lockSeconds;
        $table = $this->database->protectIdentifiers('fg_admin_pin_attempts', true);
        $updatedAt = gmdate('Y-m-d H:i:s', $now);

        if (!$this->database->transBegin()) {
            throw new RuntimeException('The ACP PIN rate limit transaction could not start.');
        }
        try {
            foreach ($this->scopeHashes($realmId, $accountId, $ip) as $hash) {
                $result = $this->database->query(
                    'INSERT INTO ' . $table
                        . ' (realm_id, account_id, ip_hash, attempts, locked_until, updated_at)'
                        . ' VALUES (?, ?, ?, 1, ?, ?)'
                        . ' ON DUPLICATE KEY UPDATE'
                        . ' attempts = IF(locked_until IS NOT NULL AND locked_until <= ?, 1, attempts + 1),'
                        . ' locked_until = IF(attempts >= ?, ?, NULL),'
                        . ' updated_at = ?',
                    [
                        $realmId,
                        $accountId,
                        $hash,
                        $this->maximumAttempts <= 1 ? $blockedUntil : null,
                        $updatedAt,
                        $now,
                        $this->maximumAttempts,
                        $blockedUntil,
                        $updatedAt,
                    ],
                );
                if ($result === false) {
                    throw new RuntimeException('The ACP PIN rate limit could not be updated.');
                }
            }
            if ($this->database->transStatus() === false) {
                throw new RuntimeException('The ACP PIN rate limit transaction failed.');
            }
            if (!$this->database->transCommit()) {
                throw new RuntimeException('The ACP PIN rate limit transaction could not commit.');
            }
        } catch (Throwable $exception) {
            $this->database->transRollback();
            throw $exception;
        }
    }

    public function clear(int $realmId, int $accountId, string $ip): void
    {
        $this->database->table('fg_admin_pin_attempts')->where([
            'realm_id' => $realmId,
            'account_id' => $accountId,
        ])->whereIn(
            'ip_hash',
            $this->scopeHashes($realmId, $accountId, $ip),
        )->delete();
    }

    private function ipHash(string $ip): string
    {
        if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
            $ip = 'invalid';
        }

        return hash_hmac('sha256', $ip, $this->secret);
    }

    private function accountHash(int $realmId, int $accountId): string
    {
        return hash_hmac(
            'sha256',
            'account|' . $realmId . '|' . $accountId,
            $this->secret,
        );
    }

    /** @return list<string> */
    private function scopeHashes(int $realmId, int $accountId, string $ip): array
    {
        return [
            $this->ipHash($ip),
            $this->accountHash($realmId, $accountId),
        ];
    }
}
