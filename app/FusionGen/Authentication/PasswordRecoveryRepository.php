<?php

namespace FusionGen\Authentication;

use CodeIgniter\Database\BaseConnection;
use Throwable;

/** Stores only SHA-256 digests of one-time recovery tokens. */
final class PasswordRecoveryRepository
{
    public function __construct(private readonly BaseConnection $database)
    {
    }

    public function create(string $token, RecoveryAccount $account, string $ipHash): bool
    {
        if (!$this->validToken($token) || $ipHash === '') {
            return false;
        }

        try {
            $this->database->transBegin();
            $this->database->table('password_recovery_key')
                ->where('email', $account->email)
                ->delete();

            $inserted = $this->database->table('password_recovery_key')->insert([
                'recoverykey' => hash('sha256', $token),
                'username' => $account->username,
                'email' => $account->email,
                'ip' => $ipHash,
                'time' => time(),
            ]);
            if (!$inserted) {
                $this->database->transRollback();

                return false;
            }
            $this->database->transCommit();

            return $this->database->transStatus() !== false;
        } catch (Throwable) {
            $this->database->transRollback();

            return false;
        }
    }

    /** Claims and deletes a still-valid token so it can never be replayed. */
    public function claim(string $token, int $lifetime): ?PasswordRecoveryToken
    {
        if (!$this->validToken($token) || $lifetime < 1) {
            return null;
        }

        $digest = hash('sha256', $token);
        try {
            $this->database->transBegin();
            $table = $this->database->protectIdentifiers(
                'password_recovery_key',
                true,
            );
            $row = $this->database->query(
                'SELECT * FROM ' . $table
                    . ' WHERE recoverykey = ? AND time >= ? LIMIT 1 FOR UPDATE',
                [$digest, time() - $lifetime],
            )->getRowArray();
            if (!is_array($row) || !is_string($row['username'] ?? null) || !is_string($row['email'] ?? null)) {
                $this->database->transRollback();

                return null;
            }

            $this->database->table('password_recovery_key')
                ->where('recoverykey', $digest)
                ->delete();
            if ($this->database->affectedRows() !== 1) {
                $this->database->transRollback();

                return null;
            }
            $this->database->transCommit();
            if ($this->database->transStatus() === false) {
                return null;
            }
        } catch (Throwable) {
            $this->database->transRollback();

            return null;
        }

        return new PasswordRecoveryToken($row['username'], $row['email']);
    }

    public function remove(string $token): void
    {
        if (!$this->validToken($token)) {
            return;
        }

        try {
            $this->database->table('password_recovery_key')
                ->where('recoverykey', hash('sha256', $token))
                ->delete();
        } catch (Throwable) {
            // Delivery failure must not disclose whether an account exists.
        }
    }

    private function validToken(string $token): bool
    {
        return preg_match('/^[a-f0-9]{64}$/', $token) === 1;
    }
}
