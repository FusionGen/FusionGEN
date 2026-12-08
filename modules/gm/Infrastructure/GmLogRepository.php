<?php

declare(strict_types=1);

namespace Modules\Gm\Infrastructure;

use CodeIgniter\Database\BaseConnection;

final class GmLogRepository
{
    public function __construct(private readonly BaseConnection $cms)
    {
    }

    /** @return list<array<string, mixed>> */
    public function latest(int $limit): array
    {
        return $this->cms->table('mod_logs')
            ->orderBy('time', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    public function record(
        string $action,
        int|string $affected,
        bool $account,
        int $realmId,
        int $moderatorId,
        string $ip,
    ): void {
        $this->cms->table('mod_logs')->insert([
            'action' => $action,
            'mod' => $moderatorId,
            'affected' => (string) $affected,
            'ip' => $ip,
            'time' => time(),
            'isAcc' => $account ? 1 : 0,
            'realm' => $realmId,
        ]);
    }
}
