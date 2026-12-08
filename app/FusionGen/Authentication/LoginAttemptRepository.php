<?php

namespace FusionGen\Authentication;

use CodeIgniter\Database\BaseConnection;

final class LoginAttemptRepository implements AtomicLoginAttemptStore
{
    public function __construct(private readonly BaseConnection $db)
    {
    }

    public function find(string $ipHash): ?LoginAttempt
    {
        $row = $this->db->table('fg_login_attempts')->where('ip_hash', $ipHash)->get()->getRowArray();

        return $row === null ? null : new LoginAttempt((int) $row['attempts'], $row['blocked_until'] === null ? null : (int) $row['blocked_until']);
    }

    public function save(string $ipHash, LoginAttempt $attempt): void
    {
        $data = [
            'attempts' => $attempt->attempts,
            'blocked_until' => $attempt->blockedUntil,
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ];
        $existing = $this->db->table('fg_login_attempts')->where('ip_hash', $ipHash)->get()->getRowArray();
        if ($existing === null) {
            $this->db->table('fg_login_attempts')->insert(['ip_hash' => $ipHash, 'created_at' => gmdate('Y-m-d H:i:s')] + $data);

            return;
        }

        $this->db->table('fg_login_attempts')->where('ip_hash', $ipHash)->update($data);
    }

    public function recordFailure(
        string $ipHash,
        int $threshold,
        int $blockDuration,
        int $now,
    ): void {
        $table = $this->db->protectIdentifiers('fg_login_attempts', true);
        $date = gmdate('Y-m-d H:i:s', $now);
        $blockedUntil = $now + $blockDuration;
        $this->db->query(
            'INSERT INTO ' . $table
                . ' (ip_hash, attempts, blocked_until, created_at, updated_at)'
                . ' VALUES (?, 1, ?, ?, ?)'
                . ' ON DUPLICATE KEY UPDATE'
                . ' attempts = IF(blocked_until IS NOT NULL AND blocked_until <= ?, 1, attempts + 1),'
                . ' blocked_until = IF(attempts >= ?, ?, NULL),'
                . ' updated_at = ?',
            [
                $ipHash,
                $threshold <= 1 ? $blockedUntil : null,
                $date,
                $date,
                $now,
                $threshold,
                $blockedUntil,
                $date,
            ],
        );
    }

    public function remove(string $ipHash): void
    {
        $this->db->table('fg_login_attempts')->where('ip_hash', $ipHash)->delete();
    }
}
