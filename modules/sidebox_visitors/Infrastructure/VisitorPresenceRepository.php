<?php

namespace Modules\SideboxVisitors\Infrastructure;

use CodeIgniter\Database\BaseConnection;
use RuntimeException;

/** Persists only pseudonymous session presence, account IDs and timestamps. */
final class VisitorPresenceRepository
{
    private const TABLE = 'fg_visitor_presence';

    public function __construct(private readonly BaseConnection $database)
    {
    }

    public function touch(string $sessionKey, ?int $accountId, int $now, int $activeCutoff): void
    {
        if (
            preg_match('/^[a-f0-9]{64}$/', $sessionKey) !== 1
            || ($accountId !== null && $accountId <= 0)
            || $now <= 0
            || $activeCutoff <= 0
            || $activeCutoff >= $now
        ) {
            throw new RuntimeException('Visitor presence input is invalid.');
        }

        $query = $this->database->query(
            'INSERT INTO ' . self::TABLE . ' (session_key, account_id, last_seen) VALUES (?, ?, ?) '
            . 'ON DUPLICATE KEY UPDATE account_id = VALUES(account_id), last_seen = VALUES(last_seen)',
            [$sessionKey, $accountId, $now],
        );
        if ($query === false) {
            throw new RuntimeException('Visitor presence could not be stored.');
        }

        if (hexdec(substr($sessionKey, 0, 2)) % 64 === intdiv($now, 300) % 64) {
            $this->database->table(self::TABLE)->where('last_seen <', $activeCutoff)->delete();
        }
    }

    public function remove(string $sessionKey): void
    {
        if (preg_match('/^[a-f0-9]{64}$/', $sessionKey) !== 1) {
            return;
        }

        $this->database->table(self::TABLE)->where('session_key', $sessionKey)->delete();
    }

    /** @return array{guests: int, members: int, total: int} */
    public function summary(int $activeCutoff): array
    {
        $row = $this->database->query(
            'SELECT '
            . 'COALESCE(SUM(CASE WHEN account_id IS NULL THEN 1 ELSE 0 END), 0) AS guests, '
            . 'COUNT(DISTINCT account_id) AS members '
            . 'FROM ' . self::TABLE . ' WHERE last_seen >= ?',
            [$activeCutoff],
        )->getRowArray();
        $guests = max(0, (int) ($row['guests'] ?? 0));
        $members = max(0, (int) ($row['members'] ?? 0));

        return ['guests' => $guests, 'members' => $members, 'total' => $guests + $members];
    }

    /** @return list<array{accountId: int, nickname: string}> */
    public function members(int $activeCutoff, int $limit): array
    {
        $rows = $this->database->table(self::TABLE . ' AS presence')
            ->select('presence.account_id, profile.nickname, MAX(presence.last_seen) AS last_seen')
            ->join('account_data AS profile', 'profile.id = presence.account_id', 'inner')
            ->where('presence.account_id IS NOT NULL', null, false)
            ->where('presence.last_seen >=', $activeCutoff)
            ->groupBy(['presence.account_id', 'profile.nickname'])
            ->orderBy('last_seen', 'DESC')
            ->limit(max(1, min(200, $limit)))
            ->get()
            ->getResultArray();
        $members = [];
        foreach ($rows as $row) {
            $accountId = (int) ($row['account_id'] ?? 0);
            $nickname = trim((string) ($row['nickname'] ?? ''));
            if ($accountId > 0 && $nickname !== '') {
                $members[] = ['accountId' => $accountId, 'nickname' => $nickname];
            }
        }

        return $members;
    }
}
