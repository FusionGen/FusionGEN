<?php

declare(strict_types=1);

namespace Modules\SideboxTopvoters\Infrastructure;

use CodeIgniter\Cache\CacheInterface;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\BaseResult;
use DateTimeImmutable;
use RuntimeException;

/** Reads and caches the current ISO week's top voters as structured data. */
final class TopVoterRepository
{
    public function __construct(
        private readonly BaseConnection $database,
        private readonly CacheInterface $cache,
        private readonly int $cacheSeconds,
    ) {
    }

    /** @return list<array{accountId: int, nickname: string, votes: int}> */
    public function currentWeek(int $limit, ?DateTimeImmutable $now = null): array
    {
        $limit = max(1, min(50, $limit));
        [$start, $end] = $this->weekRange($now ?? new DateTimeImmutable());
        $key = 'sidebox_topvoters_' . $start . '_' . $limit;
        if ($this->cacheSeconds > 0) {
            $cached = $this->cache->get($key);
            if (is_array($cached)) {
                return $this->normalize($cached, $limit);
            }
        }

        $result = $this->database->table('vote_log AS vote')
            ->select('vote.user_id, profile.nickname, COUNT(*) AS vote_count')
            ->join('account_data AS profile', 'profile.id = vote.user_id', 'inner')
            ->where('vote.time >=', $start)
            ->where('vote.time <', $end)
            ->groupBy(['vote.user_id', 'profile.nickname'])
            ->orderBy('vote_count', 'DESC', false)
            ->orderBy('profile.nickname', 'ASC')
            ->limit($limit)
            ->get();
        if (!$result instanceof BaseResult) {
            $error = $this->database->error();
            $message = is_string($error['message'] ?? null) && $error['message'] !== ''
                ? $error['message']
                : 'Unknown database error.';

            throw new RuntimeException('Top voter query failed: ' . $message);
        }

        $accounts = $this->normalize($result->getResultArray(), $limit);
        if ($this->cacheSeconds > 0) {
            $this->cache->save($key, $accounts, $this->cacheSeconds);
        }

        return $accounts;
    }

    /** @return array{0: int, 1: int} */
    private function weekRange(DateTimeImmutable $now): array
    {
        $start = $now
            ->setTime(0, 0)
            ->modify('-' . ((int) $now->format('N') - 1) . ' days');

        return [$start->getTimestamp(), $start->modify('+7 days')->getTimestamp()];
    }

    /**
     * @param array<array-key, mixed> $rows
     * @return list<array{accountId: int, nickname: string, votes: int}>
     */
    private function normalize(array $rows, int $limit): array
    {
        $accounts = [];
        foreach (array_slice($rows, 0, $limit) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $accountId = $this->positiveInteger($row['accountId'] ?? $row['user_id'] ?? null);
            $votes = $this->positiveInteger($row['votes'] ?? $row['vote_count'] ?? null);
            $nickname = is_string($row['nickname'] ?? null)
                ? preg_replace('/[\x00-\x1F\x7F]/u', '', trim($row['nickname']))
                : '';
            $nickname = is_string($nickname) ? mb_substr($nickname, 0, 32, 'UTF-8') : '';
            if ($accountId === null || $votes === null || $nickname === '') {
                continue;
            }
            $accounts[] = compact('accountId', 'nickname', 'votes');
        }

        return $accounts;
    }

    private function positiveInteger(mixed $value): ?int
    {
        if (!is_int($value) && !(is_string($value) && ctype_digit($value))) {
            return null;
        }
        $value = (int) $value;

        return $value > 0 && $value <= 4_294_967_295 ? $value : null;
    }
}
