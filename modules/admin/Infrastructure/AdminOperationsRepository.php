<?php

namespace Modules\Admin\Infrastructure;

use CodeIgniter\Database\BaseConnection;
use DateTimeImmutable;
use Throwable;

/** Bounded operational read models for the native administration area. */
final class AdminOperationsRepository
{
    public function __construct(
        private readonly BaseConnection $database,
        private readonly VisitorStatisticsRepository $visitorStatistics,
    ) {
    }

    /** @return array<string, int|float> */
    public function dashboard(): array
    {
        $today = date('Y-m-d');
        $month = date('Y-m-d', strtotime('-30 days'));

        return [
            'viewsToday' => $this->visitorStatistics->countSince($today),
            'viewsMonth' => $this->visitorStatistics->countSince($month),
            'signupsToday' => $this->sumSince('daily_signups', 'date', 'amount', $today),
            'signupsMonth' => $this->sumSince('daily_signups', 'date', 'amount', $month),
            'incomeMonth' => $this->valueFor('monthly_income', 'month', date('Y-m'), 'amount'),
            'votesMonth' => $this->valueFor('monthly_votes', 'month', date('Y-m'), 'amount'),
            'activeVisitors' => $this->activeVisitorCount(),
        ];
    }

    /** @return array{daily: list<array{label: string, value: int}>, dailyMax: int, monthly: list<array{label: string, value: int}>, monthlyMax: int} */
    public function visitorGraph(): array
    {
        try {
            $now = new DateTimeImmutable('today');
            $daily = $this->visitorStatistics->dailySeries($now);
            $monthly = $this->visitorStatistics->monthlySeries($now);
        } catch (Throwable) {
            $daily = [];
            $monthly = [];
        }

        return [
            'daily' => $daily,
            'dailyMax' => $this->seriesMaximum($daily),
            'monthly' => $monthly,
            'monthlyMax' => $this->seriesMaximum($monthly),
        ];
    }

    /** @return list<array<string, mixed>> */
    public function websiteLogs(string $module, string $search, int $offset, int $limit): array
    {
        $query = $this->database->table('logs')
            ->select('id, module, user_id, type, event, message, status, ip, time')
            ->orderBy('id', 'DESC')
            ->limit($limit, $offset);
        if ($module !== '') {
            $query->where('module', $module);
        }
        if ($search !== '') {
            $query->groupStart()
                ->like('message', $search, 'both', true, true)
                ->orLike('event', $search, 'both', true, true);
            if (ctype_digit($search)) {
                $query->orWhere('user_id', (int) $search);
            }
            if (filter_var($search, FILTER_VALIDATE_IP) !== false) {
                $query->orWhere('ip', $search);
            }
            $query->groupEnd();
        }

        return $query->get()->getResultArray();
    }

    /** @return list<array<string, mixed>> */
    public function emailLogs(int $limit = 100): array
    {
        return $this->database->table('email_log')
            ->select('id, uid, email, subject, timestamp')
            ->orderBy('id', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    /** @return list<array<string, mixed>> */
    public function emailTemplates(): array
    {
        return $this->database->table('email_templates')
            ->select('id, template_name')
            ->orderBy('template_name', 'ASC')
            ->get()
            ->getResultArray();
    }

    /** @return list<array<string, mixed>> */
    public function activeVisitors(): array
    {
        try {
            $rows = $this->database->table('fg_visitor_presence AS presence')
                ->select('presence.account_id, presence.last_seen, profile.nickname')
                ->join('account_data AS profile', 'profile.id = presence.account_id', 'left')
                ->where('presence.last_seen >=', time() - 1800)
                ->orderBy('presence.last_seen', 'DESC')
                ->limit(500)
                ->get()
                ->getResultArray();
            foreach ($rows as &$row) {
                $row['last_seen_at'] = date('Y-m-d H:i:s', (int) ($row['last_seen'] ?? 0));
            }

            return $rows;
        } catch (Throwable) {
            return [];
        }
    }

    public function purgeExpiredVisitors(): int
    {
        try {
            $builder = $this->database->table('fg_visitor_presence');
            $builder->where('last_seen <', time() - 7200)->delete();

            return $this->database->affectedRows();
        } catch (Throwable) {
            return 0;
        }
    }

    private function activeVisitorCount(): int
    {
        try {
            return $this->database->table('fg_visitor_presence')
                ->where('last_seen >=', time() - 1800)
                ->countAllResults();
        } catch (Throwable) {
            return 0;
        }
    }

    /** @param list<array{label: string, value: int}> $series */
    private function seriesMaximum(array $series): int
    {
        $maximum = 1;
        foreach ($series as $point) {
            $maximum = max($maximum, $point['value']);
        }

        return $maximum;
    }

    private function sumSince(string $table, string $dateColumn, string $valueColumn, string $date): int
    {
        try {
            $row = $this->database->table($table)
                ->selectSum($valueColumn, 'total')
                ->where($dateColumn . ' >=', $date)
                ->get()
                ->getRowArray();

            return (int) ($row['total'] ?? 0);
        } catch (Throwable) {
            return 0;
        }
    }

    private function valueFor(string $table, string $keyColumn, string $key, string $valueColumn): float
    {
        try {
            $row = $this->database->table($table)
                ->select($valueColumn)
                ->where($keyColumn, $key)
                ->get()
                ->getRowArray();

            return (float) ($row[$valueColumn] ?? 0);
        } catch (Throwable) {
            return 0;
        }
    }
}
