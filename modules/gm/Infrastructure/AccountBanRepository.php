<?php

declare(strict_types=1);

namespace Modules\Gm\Infrastructure;

use CodeIgniter\Database\BaseConnection;
use FusionGen\Emulators\CoreDefinition;
use RuntimeException;
use Throwable;

/** Uses only the authentication realm's concrete emulator mappings. */
final class AccountBanRepository
{
    public function __construct(
        private readonly BaseConnection $accounts,
        private readonly CoreDefinition $emulator,
    ) {
    }

    /** @return array{id: int, username: string}|null */
    public function account(string $username): ?array
    {
        $row = $this->accounts
            ->table($this->emulator->table('account'))
            ->select([
                $this->emulator->column('account', 'id') . ' AS id',
                $this->emulator->column('account', 'username') . ' AS username',
            ])
            ->where($this->emulator->column('account', 'username'), $username)
            ->limit(1)
            ->get()
            ->getRowArray();

        return is_array($row) && (int) ($row['id'] ?? 0) > 0
            ? ['id' => (int) $row['id'], 'username' => (string) $row['username']]
            : null;
    }

    /** @param list<int> $ids @return array<int, string> */
    public function accountNames(array $ids): array
    {
        $ids = array_values(array_unique(array_filter($ids, static fn (int $id): bool => $id > 0)));
        if ($ids === []) {
            return [];
        }

        $rows = $this->accounts
            ->table($this->emulator->table('account'))
            ->select([
                $this->emulator->column('account', 'id') . ' AS id',
                $this->emulator->column('account', 'username') . ' AS username',
            ])
            ->whereIn($this->emulator->column('account', 'id'), $ids)
            ->get()
            ->getResultArray();

        $names = [];
        foreach ($rows as $row) {
            $names[(int) $row['id']] = (string) $row['username'];
        }

        return $names;
    }

    public function supportsIpBans(): bool
    {
        if (!$this->emulator->hasTable('ip_banned')) {
            return false;
        }

        foreach (['ip', 'bandate', 'unbandate', 'bannedby', 'banreason'] as $column) {
            if (!$this->emulator->hasColumn('ip_banned', $column)) {
                return false;
            }
        }

        return true;
    }

    /** @return list<array<string, int|string>> */
    public function bans(bool $active, int $limit): array
    {
        $table = $this->emulator->table('account_banned');
        $column = fn (string $name): string => $this->emulator->column('account_banned', $name);

        return $this->accounts
            ->table($table)
            ->select([
                $column('id') . ' AS id',
                $column('bandate') . ' AS bandate',
                $column('unbandate') . ' AS unbandate',
                $column('bannedby') . ' AS bannedby',
                $column('banreason') . ' AS banreason',
                $column('active') . ' AS active',
            ])
            ->where($column('active'), $active ? 1 : 0)
            ->orderBy($column('bandate'), 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    public function banAccount(int $accountId, string $moderator, string $reason, int $expiresAt): void
    {
        $this->write(function () use ($accountId, $moderator, $reason, $expiresAt): void {
            $table = $this->emulator->table('account_banned');
            $id = $this->emulator->column('account_banned', 'id');
            $bandate = $this->emulator->column('account_banned', 'bandate');
            $values = [
                $this->emulator->column('account_banned', 'id') => $accountId,
                $bandate => time(),
                $this->emulator->column('account_banned', 'unbandate') => $expiresAt,
                $this->emulator->column('account_banned', 'bannedby') => $moderator,
                $this->emulator->column('account_banned', 'banreason') => $reason,
                $this->emulator->column('account_banned', 'active') => 1,
            ];
            $existing = $this->accounts->table($table)
                ->select($bandate)
                ->where($id, $accountId)
                ->orderBy($bandate, 'DESC')
                ->limit(1)
                ->get()
                ->getRowArray();
            if (is_array($existing)) {
                unset($values[$id]);
                $this->accounts->table($table)
                    ->where($id, $accountId)
                    ->where($bandate, $existing[$bandate])
                    ->update($values);

                return;
            }
            $this->accounts->table($table)->insert($values);
        });
    }

    public function unbanAccount(int $accountId): void
    {
        $this->write(function () use ($accountId): void {
            $this->accounts->table($this->emulator->table('account_banned'))
                ->where($this->emulator->column('account_banned', 'id'), $accountId)
                ->where($this->emulator->column('account_banned', 'active'), 1)
                ->set($this->emulator->column('account_banned', 'active'), 0)
                ->update();
        });
    }

    public function banIp(string $ip, string $moderator, string $reason, int $expiresAt): void
    {
        if (!$this->supportsIpBans()) {
            throw new RuntimeException('This emulator does not define an IP-ban schema.');
        }

        $this->write(function () use ($ip, $moderator, $reason, $expiresAt): void {
            $table = $this->emulator->table('ip_banned');
            $ipColumn = $this->emulator->column('ip_banned', 'ip');
            $values = [
                $ipColumn => $ip,
                $this->emulator->column('ip_banned', 'bandate') => time(),
                $this->emulator->column('ip_banned', 'unbandate') => $expiresAt,
                $this->emulator->column('ip_banned', 'bannedby') => $moderator,
                $this->emulator->column('ip_banned', 'banreason') => $reason,
            ];
            $exists = $this->accounts->table($table)->where($ipColumn, $ip)->countAllResults() > 0;
            if ($exists) {
                unset($values[$ipColumn]);
                $this->accounts->table($table)->where($ipColumn, $ip)->update($values);

                return;
            }
            $this->accounts->table($table)->insert($values);
        });
    }

    private function write(callable $operation): void
    {
        try {
            $this->accounts->transException(true)->transStart();
            $operation();
            if (!$this->accounts->transComplete()) {
                throw new RuntimeException('The moderation transaction could not be committed.');
            }
        } catch (Throwable $exception) {
            $this->accounts->transRollback();
            throw new RuntimeException('The authentication database rejected the moderation change.', 0, $exception);
        }
    }
}
