<?php

namespace Modules\Register\Infrastructure;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Encryption\EncrypterInterface;
use RuntimeException;
use Throwable;

/** Stores short-lived activation payloads encrypted with the installation key. */
final class PendingRegistrationRepository
{
    private const PREFIX = 'fgreg:v1:';

    public function __construct(
        private readonly BaseConnection $database,
        private readonly EncrypterInterface $encrypter,
        private readonly string $ipHashSecret,
    ) {
        if ($ipHashSecret === '') {
            throw new RuntimeException('Pending registration storage has no HMAC secret.');
        }
    }

    public function create(
        string $username,
        string $email,
        string $password,
        string $ipAddress,
        int $lifetime,
        ?int $referrerId = null,
    ): string {
        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);
        $payload = json_encode([
            'context' => $tokenHash,
            'username' => $username,
            'email' => $email,
            'password' => $password,
            'referrer_id' => $referrerId,
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        $encrypted = self::PREFIX . base64_encode(
            $this->encrypter->encrypt($payload),
        );
        $now = time();

        $this->database
            ->table('fg_pending_registrations')
            ->where('expires_at <', $now)
            ->delete();
        if (!$this->database->table('fg_pending_registrations')->insert([
            'token_hash' => $tokenHash,
            'ip_hash' => $this->ipHash($ipAddress),
            'payload' => $encrypted,
            'expires_at' => $now + $lifetime,
            'claimed_at' => null,
            'created_at' => gmdate('Y-m-d H:i:s', $now),
        ])) {
            throw new RuntimeException('Pending registration could not be stored.');
        }

        return $token;
    }

    public function claim(string $token): ?PendingRegistration
    {
        if (preg_match('/\A[0-9a-f]{64}\z/D', $token) !== 1) {
            return null;
        }

        $tokenHash = hash('sha256', $token);
        $now = time();

        try {
            $this->database->transBegin();
            $row = $this->database
                ->table('fg_pending_registrations')
                ->where('token_hash', $tokenHash)
                ->where('claimed_at', null)
                ->where('expires_at >=', $now)
                ->limit(1)
                ->get()
                ->getRowArray();
            if (!is_array($row)) {
                $this->database->transRollback();

                return null;
            }
            $updated = $this->database
                ->table('fg_pending_registrations')
                ->where('token_hash', $tokenHash)
                ->where('claimed_at', null)
                ->update(['claimed_at' => $now]);
            if (!$updated || $this->database->affectedRows() !== 1) {
                $this->database->transRollback();

                return null;
            }
            $registration = $this->decrypt(
                $tokenHash,
                (string) ($row['payload'] ?? ''),
            );
            $this->database->transCommit();
            if ($this->database->transStatus() === false) {
                return null;
            }

            return $registration;
        } catch (Throwable) {
            $this->database->transRollback();

            return null;
        }
    }

    public function complete(string $tokenHash): void
    {
        $this->database
            ->table('fg_pending_registrations')
            ->where('token_hash', $tokenHash)
            ->delete();
    }

    public function release(string $tokenHash): void
    {
        $this->database
            ->table('fg_pending_registrations')
            ->where('token_hash', $tokenHash)
            ->update(['claimed_at' => null]);
    }

    public function removeToken(string $token): void
    {
        if (preg_match('/\A[0-9a-f]{64}\z/D', $token) !== 1) {
            return;
        }

        $this->complete(hash('sha256', $token));
    }

    private function decrypt(string $tokenHash, string $value): PendingRegistration
    {
        if (!str_starts_with($value, self::PREFIX)) {
            throw new RuntimeException('Pending registration encryption is invalid.');
        }
        $ciphertext = base64_decode(substr($value, strlen(self::PREFIX)), true);
        if (!is_string($ciphertext)) {
            throw new RuntimeException('Pending registration encoding is invalid.');
        }

        $payload = json_decode(
            $this->encrypter->decrypt($ciphertext),
            true,
            8,
            JSON_THROW_ON_ERROR,
        );
        if (
            !is_array($payload)
            || !hash_equals($tokenHash, (string) ($payload['context'] ?? ''))
            || !is_string($payload['username'] ?? null)
            || !is_string($payload['email'] ?? null)
            || !is_string($payload['password'] ?? null)
            || (isset($payload['referrer_id']) && (!is_int($payload['referrer_id']) || $payload['referrer_id'] <= 0))
        ) {
            throw new RuntimeException('Pending registration payload was tampered with.');
        }

        return new PendingRegistration(
            $tokenHash,
            $payload['username'],
            $payload['email'],
            $payload['password'],
            $payload['referrer_id'] ?? null,
        );
    }

    private function ipHash(string $ipAddress): string
    {
        return hash_hmac(
            'sha256',
            'pending-registration|' . $ipAddress,
            $this->ipHashSecret,
        );
    }
}
