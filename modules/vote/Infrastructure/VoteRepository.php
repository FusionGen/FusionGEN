<?php

namespace Modules\Vote\Infrastructure;

use CodeIgniter\Cache\CacheInterface;
use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Database\BaseConnection;
use Throwable;

final class VoteRepository
{
    private const SITE_CACHE_KEY = 'vote_sites_v1';
    private const SITE_CACHE_TTL = 300;

    public function __construct(
        private readonly BaseConnection $database,
        private readonly VoteConfiguration $configuration,
        private readonly CacheInterface $cache,
    ) {
    }

    /** @return list<array<string, mixed>> */
    public function sites(int $accountId, string $ip): array
    {
        $sites = $this->allSites();
        $latestVotes = $this->latestVoteTimes(
            array_map(static fn (array $site): int => (int) ($site['id'] ?? 0), $sites),
            $accountId,
            $ip,
        );
        $now = time();
        $result = [];
        foreach ($sites as $site) {
            $siteId = (int) ($site['id'] ?? 0);
            $next = ($latestVotes[$siteId] ?? 0) + max(0, (int) ($site['hour_interval'] ?? 0)) * 3600;
            $result[] = $site + [
                'canVote' => $next <= $now,
                'nextVoteAt' => $next,
            ];
        }
        if ($this->configuration->deleteOldVotes) {
            $this->cleanup($sites);
        }

        return $result;
    }

    /** @return array<string, mixed>|null */
    public function site(int $id): ?array
    {
        foreach ($this->allSites() as $site) {
            if ((int) ($site['id'] ?? 0) === $id) {
                return $site;
            }
        }

        return null;
    }

    /** @return array<string, mixed>|null */
    public function callbackSite(CallbackProvider $provider): ?array
    {
        $matches = [];
        foreach ($this->allSites() as $site) {
            if ((int) ($site['callback_enabled'] ?? 0) !== 1) {
                continue;
            }
            $host = strtolower((string) parse_url((string) ($site['vote_url'] ?? ''), PHP_URL_HOST));
            $host = preg_replace('/^www\./', '', $host) ?? '';
            if ($host === $provider->siteHost || str_ends_with($host, '.' . $provider->siteHost)) {
                $matches[] = $site;
            }
        }

        return count($matches) === 1 ? $matches[0] : null;
    }

    public function credit(
        array $site,
        int $accountId,
        ?string $ip,
        bool $useIpLock,
    ): bool
    {
        return $this->creditResult($site, $accountId, $ip, $useIpLock)
            === CallbackCreditResult::Credited;
    }

    /** @param array<string, mixed> $site */
    public function creditCallback(array $site, int $accountId): CallbackCreditResult
    {
        return $this->creditResult($site, $accountId, null, false, true, true);
    }

    /** @param array<string, mixed> $site */
    private function creditResult(
        array $site,
        int $accountId,
        ?string $ip,
        bool $useIpLock,
        bool $acceptDuplicate = false,
        bool $callbackRequest = false,
    ): CallbackCreditResult
    {
        if (!$this->validCreditRequest($site, $accountId)) {
            return CallbackCreditResult::Rejected;
        }

        $locks = [$this->lockName((int) $site['id'], 'account:' . $accountId)];
        if ($useIpLock && $ip !== null) {
            $locks[] = $this->lockName((int) $site['id'], 'ip:' . $ip);
        }
        sort($locks, SORT_STRING);
        if (!$this->acquire($locks)) {
            return CallbackCreditResult::Rejected;
        }

        try {
            $this->database->transBegin();
            $lockedSite = $this->database->query(
                'SELECT * FROM vote_sites WHERE id = ?',
                [(int) $site['id']],
            )->getRowArray();
            if (
                !is_array($lockedSite)
                || !$this->validCreditRequest($lockedSite, $accountId)
                || ((int) $lockedSite['callback_enabled'] === 1) !== $callbackRequest
                || ($callbackRequest
                    && !hash_equals((string) $lockedSite['vote_url'], (string) ($site['vote_url'] ?? '')))
            ) {
                $this->database->transRollback();

                return CallbackCreditResult::Rejected;
            }
            $site = $lockedSite;
            $account = $this->database->query(
                'SELECT id FROM account_data WHERE id = ? FOR UPDATE',
                [$accountId],
            )->getRowArray();
            if (!is_array($account)) {
                $this->database->transRollback();

                return CallbackCreditResult::Rejected;
            }
            if (!$this->canVote($site, $accountId, $ip, $useIpLock)) {
                $this->database->transRollback();

                return $acceptDuplicate
                    ? CallbackCreditResult::Duplicate
                    : CallbackCreditResult::Rejected;
            }

            $now = time();
            $logged = $this->database->table('vote_log')->insert([
                'vote_site_id' => (int) $site['id'],
                'user_id' => $accountId,
                'ip' => $ip ?? '0.0.0.0',
                'time' => $now,
            ]);
            if (!$logged || $this->database->affectedRows() !== 1) {
                $this->database->transRollback();

                return CallbackCreditResult::Rejected;
            }
            $this->database->query(
                'UPDATE account_data SET vp = COALESCE(vp, 0) + ?, '
                . 'total_votes = COALESCE(total_votes, 0) + 1 WHERE id = ?',
                [(int) $site['points_per_vote'], $accountId],
            );
            if ($this->database->affectedRows() !== 1) {
                $this->database->transRollback();

                return CallbackCreditResult::Rejected;
            }
            $this->database->query(
                'INSERT INTO monthly_votes (month, amount) VALUES (?, 1) '
                . 'ON DUPLICATE KEY UPDATE amount = amount + 1',
                [gmdate('Y-m')],
            );
            if (!$this->database->transStatus()) {
                $this->database->transRollback();

                return CallbackCreditResult::Rejected;
            }
            $this->database->transCommit();

            return CallbackCreditResult::Credited;
        } catch (Throwable) {
            $this->database->transRollback();

            return CallbackCreditResult::Rejected;
        } finally {
            $this->release($locks);
        }
    }

    /** @param array<string, mixed> $site */
    private function validCreditRequest(array $site, int $accountId): bool
    {
        $siteId = filter_var($site['id'] ?? null, FILTER_VALIDATE_INT);
        $interval = filter_var($site['hour_interval'] ?? null, FILTER_VALIDATE_INT);
        $points = filter_var($site['points_per_vote'] ?? null, FILTER_VALIDATE_INT);

        return $accountId > 0
            && $siteId !== false
            && $siteId > 0
            && $interval !== false
            && $interval >= 1
            && $interval <= 168
            && $points !== false
            && $points >= 0
            && $points <= 255;
    }

    /** @param array<string, int|string> $values */
    public function create(array $values): bool
    {
        $created = $this->database->table('vote_sites')->insert($values);
        if ($created) {
            $this->cache->delete(self::SITE_CACHE_KEY);
        }

        return $created;
    }

    /** @param array<string, int|string> $values */
    public function update(int $id, array $values): bool
    {
        $updated = $this->database->table('vote_sites')->where('id', $id)->update($values);
        if ($updated) {
            $this->cache->delete(self::SITE_CACHE_KEY);
        }

        return $updated;
    }

    public function delete(int $id): bool
    {
        $deleted = $this->database->table('vote_sites')->where('id', $id)->delete();
        if ($deleted) {
            $this->cache->delete(self::SITE_CACHE_KEY);
        }

        return $deleted;
    }

    /** @return list<array<string, mixed>> */
    private function allSites(): array
    {
        $cached = $this->cache->get(self::SITE_CACHE_KEY);
        if (is_array($cached)) {
            return array_values(array_filter($cached, 'is_array'));
        }

        $sites = $this->database->table('vote_sites')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
        $this->cache->save(self::SITE_CACHE_KEY, $sites, self::SITE_CACHE_TTL);

        return $sites;
    }

    /** @param list<int> $siteIds @return array<int, int> */
    private function latestVoteTimes(array $siteIds, int $accountId, string $ip): array
    {
        $siteIds = array_values(array_unique(array_filter($siteIds, static fn (int $id): bool => $id > 0)));
        if ($siteIds === []) {
            return [];
        }

        $builder = $this->database->table('vote_log')
            ->select('vote_site_id, MAX(time) AS last_vote', false)
            ->whereIn('vote_site_id', $siteIds)
            ->groupStart()
            ->where('user_id', $accountId);
        if ($this->configuration->ipLock && $ip !== '') {
            $builder->orWhere('ip', $ip);
        }
        $rows = $builder->groupEnd()
            ->groupBy('vote_site_id')
            ->get()
            ->getResultArray();

        $latest = [];
        foreach ($rows as $row) {
            $siteId = (int) ($row['vote_site_id'] ?? 0);
            if ($siteId > 0) {
                $latest[$siteId] = max(0, (int) ($row['last_vote'] ?? 0));
            }
        }

        return $latest;
    }

    private function canVote(array $site, int $accountId, ?string $ip, bool $useIpLock): bool
    {
        return $this->recentBuilder($site, $accountId, $ip, $useIpLock)->countAllResults() === 0;
    }

    private function recentBuilder(
        array $site,
        int $accountId,
        ?string $ip,
        bool $useIpLock,
    ): BaseBuilder
    {
        $after = time() - ((int) $site['hour_interval'] * 3600);
        $builder = $this->database->table('vote_log')
            ->where('vote_site_id', (int) $site['id'])
            ->where('time >', $after);
        if ($useIpLock && $ip !== null) {
            $builder->groupStart()
                ->where('user_id', $accountId)
                ->orWhere('ip', $ip)
                ->groupEnd();
        } else {
            $builder->where('user_id', $accountId);
        }

        return $builder;
    }

    /** @param list<array<string, mixed>> $sites */
    private function cleanup(array $sites): void
    {
        if ($this->cache->get('vote_log_cleanup') === true) {
            return;
        }
        $this->cache->save('vote_log_cleanup', true, 3600);
        // Weekly voter rankings require the complete current ISO week.
        $maximum = 168;
        foreach ($sites as $site) {
            $maximum = max($maximum, (int) ($site['hour_interval'] ?? 0));
        }
        $this->database->table('vote_log')->where('time <', time() - ($maximum * 3600))->delete();
    }

    private function lockName(int $siteId, string $identity): string
    {
        return 'fg_vote_' . substr(hash('sha256', $siteId . ':' . $identity), 0, 56);
    }

    /** @param list<string> $locks */
    private function acquire(array $locks): bool
    {
        $acquired = [];
        foreach ($locks as $lock) {
            $row = $this->database->query('SELECT GET_LOCK(?, 5) AS acquired', [$lock])->getRowArray();
            if ((int) ($row['acquired'] ?? 0) !== 1) {
                $this->release($acquired);

                return false;
            }
            $acquired[] = $lock;
        }

        return true;
    }

    /** @param list<string> $locks */
    private function release(array $locks): void
    {
        foreach (array_reverse($locks) as $lock) {
            $this->database->query('DO RELEASE_LOCK(?)', [$lock]);
        }
    }
}
