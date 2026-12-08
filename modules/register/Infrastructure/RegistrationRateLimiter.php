<?php

namespace Modules\Register\Infrastructure;

use CodeIgniter\Database\BaseConnection;
use LogicException;
use Throwable;

/** Persistent HMAC-IP request limiter for account creation and availability checks. */
final class RegistrationRateLimiter
{
    /** @var \Closure(): int */
    private readonly \Closure $clock;

    public function __construct(
        private readonly BaseConnection $database,
        private readonly string $secret,
        private readonly int $threshold,
        private readonly int $blockDuration,
        ?\Closure $clock = null,
    ) {
        if ($secret === '' || $threshold < 3 || $blockDuration < 60) {
            throw new LogicException('Registration rate limiter is not configured securely.');
        }

        $this->clock = $clock ?? static fn (): int => time();
    }

    /** Returns seconds remaining, or zero when the request may continue. */
    public function consume(string $ipAddress): int
    {
        if (filter_var($ipAddress, FILTER_VALIDATE_IP) === false) {
            return $this->blockDuration;
        }

        $hash = hash_hmac('sha256', 'register|' . $ipAddress, $this->secret);
        $now = ($this->clock)();

        try {
            $this->database->transBegin();
            $table = $this->database->protectIdentifiers(
                'fg_registration_attempts',
                true,
            );
            $row = $this->database->query(
                'SELECT * FROM ' . $table . ' '
                . 'WHERE ip_hash = ? FOR UPDATE',
                [$hash],
            )->getRowArray();
            if (!is_array($row)) {
                $inserted = $this->database
                    ->table('fg_registration_attempts')
                    ->insert([
                        'ip_hash' => $hash,
                        'attempts' => 1,
                        'window_started' => $now,
                        'blocked_until' => null,
                        'updated_at' => gmdate('Y-m-d H:i:s', $now),
                    ]);
                if (!$inserted) {
                    $this->database->transRollback();

                    return $this->blockDuration;
                }
                $this->database->transCommit();

                return 0;
            }

            $blockedUntil = (int) ($row['blocked_until'] ?? 0);
            if ($blockedUntil > $now) {
                $this->database->transCommit();

                return $blockedUntil - $now;
            }

            $windowStarted = (int) ($row['window_started'] ?? 0);
            $attempts = (int) ($row['attempts'] ?? 0);
            if ($windowStarted <= 0 || $now - $windowStarted >= $this->blockDuration) {
                $windowStarted = $now;
                $attempts = 0;
            }

            ++$attempts;
            $blockedUntil = $attempts > $this->threshold
                ? $now + $this->blockDuration
                : 0;
            $updated = $this->database
                ->table('fg_registration_attempts')
                ->where('ip_hash', $hash)
                ->update([
                    'attempts' => $attempts,
                    'window_started' => $windowStarted,
                    'blocked_until' => $blockedUntil > 0 ? $blockedUntil : null,
                    'updated_at' => gmdate('Y-m-d H:i:s', $now),
                ]);
            if (!$updated) {
                $this->database->transRollback();

                return $this->blockDuration;
            }
            $this->database->transCommit();
            if ($this->database->transStatus() === false) {
                return $this->blockDuration;
            }

            return $blockedUntil > 0 ? $this->blockDuration : 0;
        } catch (Throwable) {
            $this->database->transRollback();

            return $this->blockDuration;
        }
    }
}
