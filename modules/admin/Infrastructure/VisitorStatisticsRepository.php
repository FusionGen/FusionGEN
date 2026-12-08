<?php

declare(strict_types=1);

namespace Modules\Admin\Infrastructure;

use CodeIgniter\Cache\CacheInterface;
use CodeIgniter\Database\BaseConnection;
use DateTimeImmutable;
use RuntimeException;
use Throwable;

/** Stores and reads bounded visitor statistics without retaining IP addresses. */
final class VisitorStatisticsRepository
{
    private const TABLE = 'fg_daily_visitors';
    private const CACHE_TTL = 60;

    public function __construct(
        private readonly BaseConnection $database,
        private readonly CacheInterface $cache,
    ) {
    }

    public function record(string $date, string $visitorKey, int $firstSeen): void
    {
        if (
            !$this->validDate($date)
            || preg_match('/^[a-f0-9]{64}$/', $visitorKey) !== 1
            || $firstSeen <= 0
        ) {
            throw new RuntimeException('Visitor statistics input is invalid.');
        }

        $result = $this->database->query(
            'INSERT IGNORE INTO ' . self::TABLE
            . ' (visit_date, visitor_key, first_seen) VALUES (?, ?, ?)',
            [$date, $visitorKey, $firstSeen],
        );
        if ($result === false) {
            throw new RuntimeException('Visitor statistics could not be stored.');
        }
    }

    public function countSince(string $date): int
    {
        if (!$this->validDate($date)) {
            return 0;
        }

        try {
            $key = 'visitor_count_since_' . hash('sha256', $date);
            $cached = $this->cache->get($key);
            if (is_int($cached) && $cached >= 0) {
                return $cached;
            }

            $count = $this->database->table(self::TABLE)
                ->where('visit_date >=', $date)
                ->countAllResults();
            $this->cache->save($key, $count, self::CACHE_TTL);

            return $count;
        } catch (Throwable) {
            return 0;
        }
    }

    /** @return list<array{label: string, value: int}> */
    public function dailySeries(DateTimeImmutable $now): array
    {
        $cacheKey = 'visitor_daily_series_' . $now->format('Y-m-d');
        $cached = $this->cachedSeries($cacheKey);
        if ($cached !== null) {
            return $cached;
        }

        $start = $now->modify('first day of this month')->format('Y-m-d');
        $counts = $this->countsByDate($start);
        $series = [];
        $cursor = new DateTimeImmutable($start);
        while ($cursor <= $now) {
            $date = $cursor->format('Y-m-d');
            $series[] = [
                'label' => $cursor->format('d'),
                'value' => $counts[$date] ?? 0,
            ];
            $cursor = $cursor->modify('+1 day');
        }
        $this->cache->save($cacheKey, $series, self::CACHE_TTL);

        return $series;
    }

    /** @return list<array{label: string, value: int}> */
    public function monthlySeries(DateTimeImmutable $now): array
    {
        $cacheKey = 'visitor_monthly_series_' . $now->format('Y-m');
        $cached = $this->cachedSeries($cacheKey);
        if ($cached !== null) {
            return $cached;
        }

        $start = $now->modify('first day of this month')->modify('-11 months');
        $rows = $this->database->table(self::TABLE)
            ->select("DATE_FORMAT(visit_date, '%Y-%m') AS visit_month, COUNT(*) AS visitor_count", false)
            ->where('visit_date >=', $start->format('Y-m-d'))
            ->groupBy("DATE_FORMAT(visit_date, '%Y-%m')", false)
            ->orderBy('visit_month', 'ASC')
            ->get()
            ->getResultArray();
        $counts = [];
        foreach ($rows as $row) {
            $month = (string) ($row['visit_month'] ?? '');
            if (preg_match('/^[0-9]{4}-[0-9]{2}$/', $month) === 1) {
                $counts[$month] = max(0, (int) ($row['visitor_count'] ?? 0));
            }
        }

        $series = [];
        $cursor = $start;
        for ($month = 0; $month < 12; $month++) {
            $key = $cursor->format('Y-m');
            $series[] = ['label' => $key, 'value' => $counts[$key] ?? 0];
            $cursor = $cursor->modify('+1 month');
        }
        $this->cache->save($cacheKey, $series, self::CACHE_TTL);

        return $series;
    }

    /** @return array<string, int> */
    private function countsByDate(string $start): array
    {
        $rows = $this->database->table(self::TABLE)
            ->select('visit_date, COUNT(*) AS visitor_count')
            ->where('visit_date >=', $start)
            ->groupBy('visit_date')
            ->orderBy('visit_date', 'ASC')
            ->get()
            ->getResultArray();
        $counts = [];
        foreach ($rows as $row) {
            $date = (string) ($row['visit_date'] ?? '');
            if ($this->validDate($date)) {
                $counts[$date] = max(0, (int) ($row['visitor_count'] ?? 0));
            }
        }

        return $counts;
    }

    private function validDate(string $date): bool
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }

    /** @return list<array{label: string, value: int}>|null */
    private function cachedSeries(string $key): ?array
    {
        $cached = $this->cache->get($key);
        if (!is_array($cached)) {
            return null;
        }

        $series = [];
        foreach ($cached as $point) {
            if (!is_array($point) || !is_string($point['label'] ?? null)) {
                return null;
            }
            $series[] = [
                'label' => $point['label'],
                'value' => max(0, (int) ($point['value'] ?? 0)),
            ];
        }

        return $series;
    }
}
