<?php

namespace Modules\SideboxDonationGoal\Infrastructure;

use CodeIgniter\Cache\CacheInterface;
use CodeIgniter\Database\BaseConnection;
use Throwable;

/** Reads one indexed CMS monthly-income record without loading the legacy donation module. */
final class MonthlyDonationReader
{
    public function __construct(
        private readonly BaseConnection $database,
        private readonly CacheInterface $cache,
    ) {
    }

    public function amount(string $month): int
    {
        if (preg_match('/^[0-9]{4}-(0[1-9]|1[0-2])$/', $month) !== 1) {
            return 0;
        }

        $key = 'sidebox_donation_goal_' . $month;
        $cached = $this->cache->get($key);
        if (is_int($cached) && $cached >= 0) {
            return $cached;
        }

        try {
            $row = $this->database->table('monthly_income')
                ->select('amount')
                ->where('month', $month)
                ->limit(1)
                ->get()
                ->getRowArray();
        } catch (Throwable $exception) {
            log_message('error', 'Donation goal monthly income is unavailable: {message}', [
                'message' => $exception->getMessage(),
            ]);

            return 0;
        }
        $amount = is_array($row) ? max(0, (int) ($row['amount'] ?? 0)) : 0;
        $this->cache->save($key, $amount, 30);

        return $amount;
    }
}
