<?php

declare(strict_types=1);

namespace FusionGen\Email;

use CodeIgniter\Cache\CacheInterface;
use CodeIgniter\Database\BaseConnection;
use Throwable;

/** Durable mail outbox with atomic, expiring database leases. */
final class MailQueueRepository
{
    private const TABLE = 'fg_mail_queue';
    private const CACHE_KEY = 'fusiongen_mail_queue_pending';
    private const MAXIMUM_ATTEMPTS = 5;
    private const LEASE_SECONDS = 120;

    public function __construct(
        private readonly BaseConnection $database,
        private readonly CacheInterface $cache,
        private readonly MailQueuePayloadCipher $cipher,
    ) {
    }

    /** @param array<string, mixed> $payload */
    public function enqueue(string $type, array $payload): bool
    {
        try {
            $encrypted = $this->cipher->encrypt($type, $payload);
            if (strlen($encrypted) > 1_048_576) {
                return false;
            }

            $now = gmdate('Y-m-d H:i:s');
            $inserted = $this->database->table(self::TABLE)->insert([
                'type' => $type,
                'payload' => $encrypted,
                'attempts' => 0,
                'available_at' => $now,
                'lease_token' => null,
                'lease_expires_at' => null,
                'created_at' => $now,
                'failed_at' => null,
            ]);
            if ($inserted !== true) {
                return false;
            }

            $this->purgeFailed();
            $this->rememberPending();

            return true;
        } catch (Throwable $exception) {
            log_message('warning', 'Email could not be queued: {message}', [
                'message' => $exception->getMessage(),
            ]);

            return false;
        }
    }

    public function hasPending(): bool
    {
        try {
            $cached = $this->cache->get(self::CACHE_KEY);
        } catch (Throwable) {
            $cached = null;
        }
        if ($cached === 'yes') {
            return true;
        }
        if ($cached === 'no') {
            return false;
        }

        try {
            $now = gmdate('Y-m-d H:i:s');
            $pending = $this->database->table(self::TABLE)
                ->where('failed_at', null)
                ->where('available_at <=', $now)
                ->groupStart()
                    ->where('lease_expires_at', null)
                    ->orWhere('lease_expires_at <', $now)
                ->groupEnd()
                ->limit(1)
                ->countAllResults() > 0;
            $this->rememberPending($pending);

            return $pending;
        } catch (Throwable) {
            return false;
        }
    }

    /** @return list<array<string, mixed>> */
    public function claim(int $limit): array
    {
        $limit = max(1, min(10, $limit));
        $now = gmdate('Y-m-d H:i:s');

        try {
            $candidates = $this->database->table(self::TABLE)
                ->select('id')
                ->where('failed_at', null)
                ->where('available_at <=', $now)
                ->groupStart()
                    ->where('lease_expires_at', null)
                    ->orWhere('lease_expires_at <', $now)
                ->groupEnd()
                ->orderBy('id', 'ASC')
                ->limit($limit * 3)
                ->get()
                ->getResultArray();
        } catch (Throwable) {
            return [];
        }

        $claimed = [];
        foreach ($candidates as $candidate) {
            $id = (int) ($candidate['id'] ?? 0);
            if ($id <= 0) {
                continue;
            }

            try {
                $leaseToken = bin2hex(random_bytes(32));
                $updated = $this->database->table(self::TABLE)
                    ->where('id', $id)
                    ->where('failed_at', null)
                    ->where('available_at <=', $now)
                    ->groupStart()
                        ->where('lease_expires_at', null)
                        ->orWhere('lease_expires_at <', $now)
                    ->groupEnd()
                    ->update([
                        'lease_token' => $leaseToken,
                        'lease_expires_at' => gmdate(
                            'Y-m-d H:i:s',
                            time() + self::LEASE_SECONDS,
                        ),
                    ]);
                if ($updated !== true || $this->database->affectedRows() !== 1) {
                    continue;
                }

                $row = $this->database->table(self::TABLE)
                    ->select('*')
                    ->where('id', $id)
                    ->where('lease_token', $leaseToken)
                    ->limit(1)
                    ->get()
                    ->getRowArray();
                if (is_array($row)) {
                    $claimed[] = $row;
                }
            } catch (Throwable) {
                continue;
            }

            if (count($claimed) >= $limit) {
                break;
            }
        }

        return $claimed;
    }

    public function delivered(int $id, string $leaseToken): void
    {
        if ($id <= 0 || !$this->validLeaseToken($leaseToken)) {
            return;
        }

        try {
            $this->database->table(self::TABLE)
                ->where('id', $id)
                ->where('lease_token', $leaseToken)
                ->delete();
        } catch (Throwable) {
            return;
        }
        $this->forgetPending();
    }

    /**
     * Returns operational metadata only. Encrypted payloads never enter ACP data.
     *
     * @return list<array<string, mixed>>
     */
    public function summaries(int $limit = 250): array
    {
        try {
            return $this->database->table(self::TABLE)
                ->select([
                    'id',
                    'type',
                    'attempts',
                    'available_at',
                    'lease_expires_at',
                    'created_at',
                    'failed_at',
                ])
                ->orderBy('failed_at', 'DESC')
                ->orderBy('id', 'DESC')
                ->limit(max(1, min(250, $limit)))
                ->get()
                ->getResultArray();
        } catch (Throwable) {
            return [];
        }
    }

    public function retryFailed(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }

        try {
            $updated = $this->database->table(self::TABLE)
                ->where('id', $id)
                ->where('failed_at IS NOT NULL', null, false)
                ->update([
                    'attempts' => 0,
                    'available_at' => gmdate('Y-m-d H:i:s'),
                    'lease_token' => null,
                    'lease_expires_at' => null,
                    'failed_at' => null,
                ]);
            if ($updated !== true || $this->database->affectedRows() !== 1) {
                return false;
            }
        } catch (Throwable) {
            return false;
        }

        $this->rememberPending();

        return true;
    }

    public function discardFailed(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }

        try {
            $deleted = $this->database->table(self::TABLE)
                ->where('id', $id)
                ->where('failed_at IS NOT NULL', null, false)
                ->delete();
            if ($deleted !== true || $this->database->affectedRows() !== 1) {
                return false;
            }
        } catch (Throwable) {
            return false;
        }

        $this->forgetPending();

        return true;
    }

    /** Removes queued mail that still contains data for an erased account. */
    public function purgeForAccount(
        int $accountId,
        string $username,
        string $email,
    ): void {
        if ($accountId <= 0) {
            return;
        }

        $rows = $this->database->table(self::TABLE)
            ->select('*')
            ->get()
            ->getResultArray();
        foreach ($rows as $row) {
            $id = (int) ($row['id'] ?? 0);
            $type = is_string($row['type'] ?? null) ? $row['type'] : '';
            $encrypted = is_string($row['payload'] ?? null)
                ? $row['payload']
                : '';
            if ($id <= 0 || $type === '' || $encrypted === '') {
                continue;
            }

            try {
                $payload = $this->cipher->decrypt($type, $encrypted);
                $matches = (int) ($payload['accountId'] ?? 0) === $accountId
                    || $this->sameValue($payload['username'] ?? null, $username)
                    || ($email !== '' && (
                        $this->sameValue($payload['email'] ?? null, $email)
                        || $this->sameValue(
                            $payload['recipient'] ?? null,
                            $email,
                        )
                    ));
            } catch (Throwable $exception) {
                $matches = true;
                log_message(
                    'warning',
                    'An unreadable mail queue payload was discarded during account erasure: {message}',
                    ['message' => $exception->getMessage()],
                );
            }

            if ($matches) {
                $deleted = $this->database->table(self::TABLE)
                    ->where('id', $id)
                    ->delete();
                if ($deleted !== true) {
                    throw new \RuntimeException(
                        'An account mail queue entry could not be deleted.',
                    );
                }
            }
        }
        $this->forgetPending();
    }

    private function sameValue(mixed $value, string $expected): bool
    {
        return is_string($value)
            && $expected !== ''
            && hash_equals(
                mb_strtolower($expected),
                mb_strtolower(trim($value)),
            );
    }

    public function failed(
        int $id,
        string $leaseToken,
        int $previousAttempts,
        bool $permanent = false,
    ): void {
        if ($id <= 0 || !$this->validLeaseToken($leaseToken)) {
            return;
        }

        $attempts = max(1, $previousAttempts + 1);
        $data = [
            'attempts' => $attempts,
            'lease_token' => null,
            'lease_expires_at' => null,
        ];
        if ($permanent || $attempts >= self::MAXIMUM_ATTEMPTS) {
            $data['failed_at'] = gmdate('Y-m-d H:i:s');
        } else {
            $delay = min(3_600, 60 * (2 ** min(5, $attempts - 1)));
            $data['available_at'] = gmdate('Y-m-d H:i:s', time() + $delay);
        }

        try {
            $this->database->table(self::TABLE)
                ->where('id', $id)
                ->where('lease_token', $leaseToken)
                ->update($data);
        } catch (Throwable) {
            return;
        }
        $this->forgetPending();
    }

    private function rememberPending(bool $pending = true): void
    {
        try {
            $this->cache->save(self::CACHE_KEY, $pending ? 'yes' : 'no', 30);
        } catch (Throwable) {
            // The database outbox remains authoritative.
        }
    }

    private function forgetPending(): void
    {
        try {
            $this->cache->delete(self::CACHE_KEY);
        } catch (Throwable) {
            // The next request queries the database directly.
        }
    }

    private function purgeFailed(): void
    {
        try {
            $this->database->table(self::TABLE)
                ->where('failed_at <', gmdate('Y-m-d H:i:s', time() - 2_592_000))
                ->delete();
        } catch (Throwable) {
            // A later enqueue retries request-driven cleanup.
        }
    }

    private function validLeaseToken(string $token): bool
    {
        return preg_match('/^[a-f0-9]{64}$/D', $token) === 1;
    }
}
