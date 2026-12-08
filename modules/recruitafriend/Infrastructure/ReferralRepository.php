<?php

declare(strict_types=1);

namespace Modules\Recruitafriend\Infrastructure;

use CodeIgniter\Database\BaseConnection;
use FusionGen\Emulators\EmulatorRegistry;
use FusionGen\Realms\RealmRegistry;
use Modules\Register\Domain\AccountCreatedEvent;

/** Reads old core referral links and new CMS links without per-recruit queries. */
final class ReferralRepository
{
    public function __construct(
        private readonly BaseConnection $cms,
        private readonly BaseConnection $accounts,
        private readonly RealmRegistry $realms,
    ) {
    }

    public function record(AccountCreatedEvent $event): void
    {
        $referrerId = $event->referrerId;
        if ($referrerId === null || $referrerId === $event->accountId) {
            return;
        }

        $definition = EmulatorRegistry::for($event->emulator);
        $accountTable = $definition->table('account');
        $idColumn = $definition->column('account', 'id');
        $exists = $this->accounts->table($accountTable)
            ->where($idColumn, $referrerId)
            ->limit(1)
            ->countAllResults() === 1;
        if (!$exists) {
            return;
        }

        $this->cms->table('fg_raf_referrals')->ignore(true)->insert([
            'recruit_account_id' => $event->accountId,
            'referrer_account_id' => $referrerId,
            'created_at' => gmdate('Y-m-d H:i:s'),
        ]);

        if ($definition->hasColumn('account', 'recruiter')) {
            $this->accounts->table($accountTable)
                ->where($idColumn, $event->accountId)
                ->where($definition->column('account', 'recruiter'), 0)
                ->update([$definition->column('account', 'recruiter') => $referrerId]);
        }
    }

    /** @return list<array{id: int, username: string, joined: string}> */
    public function recruits(int $referrerId): array
    {
        $primary = $this->realms->all()[0] ?? null;
        if ($primary === null) {
            return [];
        }

        $definition = EmulatorRegistry::for($primary->emulator);
        $accountTable = $definition->table('account');
        $idColumn = $definition->column('account', 'id');
        $ids = [];
        foreach ($this->cms->table('fg_raf_referrals')
            ->select('recruit_account_id')
            ->where('referrer_account_id', $referrerId)
            ->get()->getResultArray() as $row) {
            $ids[(int) $row['recruit_account_id']] = true;
        }

        if ($definition->hasColumn('account', 'recruiter')) {
            $legacy = $this->accounts->table($accountTable)
                ->select($idColumn)
                ->where($definition->column('account', 'recruiter'), $referrerId)
                ->get()->getResultArray();
            foreach ($legacy as $row) {
                $ids[(int) $row[$idColumn]] = true;
            }
        }
        if ($ids === []) {
            return [];
        }

        $columns = [
            $idColumn,
            $definition->column('account', 'username'),
        ];
        $joinedColumn = $definition->hasColumn('account', 'joindate')
            ? $definition->column('account', 'joindate')
            : null;
        if ($joinedColumn !== null) {
            $columns[] = $joinedColumn;
        }
        $result = [];
        foreach ($this->accounts->table($accountTable)
            ->select(implode(', ', $columns))
            ->whereIn($idColumn, array_keys($ids))
            ->orderBy($idColumn, 'DESC')
            ->get()->getResultArray() as $row) {
            $result[] = [
                'id' => (int) $row[$idColumn],
                'username' => (string) $row[$definition->column('account', 'username')],
                'joined' => $joinedColumn === null ? '' : (string) ($row[$joinedColumn] ?? ''),
            ];
        }

        return $result;
    }
}
