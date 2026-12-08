<?php

namespace FusionGen\Authentication;

use CodeIgniter\Database\BaseConnection;
use LogicException;
use Throwable;

/** Persistent, HMAC-keyed request limiter for password recovery emails. */
final class PasswordRecoveryRateLimiter
{
    public function __construct(
        private readonly BaseConnection $database,
        private readonly string $secret,
        private readonly int $threshold = 3,
        private readonly int $window = 900,
    ) {
        if ($secret === '' || $threshold < 1 || $window < 1) {
            throw new LogicException('Password recovery rate limiter is not configured securely.');
        }
    }

    /** Applies atomic request limits to both the source IP and target address. */
    public function permit(string $ipAddress, string $email): bool
    {
        $email = strtolower(trim($email));
        if (
            filter_var($ipAddress, FILTER_VALIDATE_IP) === false
            || filter_var($email, FILTER_VALIDATE_EMAIL) === false
        ) {
            return false;
        }

        $hashes = [
            $this->scopeHash('ip', $ipAddress),
            $this->scopeHash('email', $email),
        ];
        $now = time();
        $expiresAt = $now + $this->window;
        $maximumStoredAttempts = $this->threshold + 1;
        try {
            if (!$this->database->transBegin()) {
                return false;
            }
            $table = $this->database->protectIdentifiers(
                'password_recovery_attempts',
                true,
            );
            foreach ($hashes as $hash) {
                if ($this->database->query(
                    'INSERT INTO ' . $table . ' (ip_hash, attempts, expires_at)'
                        . ' VALUES (?, 1, ?)'
                        . ' ON DUPLICATE KEY UPDATE'
                        . ' attempts = IF(expires_at <= ?, 1, LEAST(attempts + 1, ?)),'
                        . ' expires_at = IF(expires_at <= ?, ?, expires_at)',
                    [
                        $hash,
                        $expiresAt,
                        $now,
                        $maximumStoredAttempts,
                        $now,
                        $expiresAt,
                    ],
                ) === false) {
                    $this->database->transRollback();

                    return false;
                }
            }

            $rows = $this->database->table('password_recovery_attempts')
                ->select('attempts')
                ->whereIn('ip_hash', $hashes)
                ->get()
                ->getResultArray();
            $permitted = count($rows) === count($hashes);
            foreach ($rows as $row) {
                if ((int) ($row['attempts'] ?? $maximumStoredAttempts) > $this->threshold) {
                    $permitted = false;
                }
            }
            if (
                $this->database->transStatus() === false
                || !$this->database->transCommit()
            ) {
                return false;
            }

            return $permitted;
        } catch (Throwable) {
            $this->database->transRollback();

            return false;
        }
    }

    private function scopeHash(string $scope, string $value): string
    {
        return hash_hmac(
            'sha256',
            'password-recovery|' . $scope . '|' . $value,
            $this->secret,
        );
    }
}
