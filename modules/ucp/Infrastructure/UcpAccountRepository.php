<?php

namespace Modules\Ucp\Infrastructure;

use CodeIgniter\Database\BaseConnection;
use FusionGen\Emulators\CoreDefinition;
use Modules\Ucp\Domain\ProfileUpdateResult;
use Throwable;

/** Reads and updates only the authenticated account's CMS and emulator data. */
final class UcpAccountRepository
{
    /** @var array<string, string> */
    private const CMS_LANGUAGES = [
        'en' => 'english',
        'fr' => 'french',
        'es' => 'spanish',
        'ro' => 'romanian',
        'de' => 'german',
    ];

    public function __construct(
        private readonly BaseConnection $cms,
        private readonly BaseConnection $accounts,
        private readonly CoreDefinition $emulator,
        private readonly int $playerGroupId,
    ) {
    }

    /** @return array<string, mixed>|null */
    public function overview(int $accountId): ?array
    {
        if ($accountId <= 0) {
            return null;
        }

        try {
            $account = $this->accounts
                ->query($this->emulator->query('get_account_id'), [$accountId])
                ->getRowArray();
            if (!is_array($account)) {
                return null;
            }

            $profile = $this->cms
                ->table('account_data AS profile')
                ->select(
                    'profile.nickname, profile.location, profile.language, '
                    . 'profile.avatar, profile.vp, profile.dp, '
                    . 'profile.total_votes, avatars.avatar AS avatar_name',
                )
                ->join('avatars', 'avatars.id = profile.avatar', 'left')
                ->where('profile.id', $accountId)
                ->limit(1)
                ->get()
                ->getRowArray();

            $account['nickname'] = is_array($profile)
                ? (string) ($profile['nickname'] ?? '')
                : (string) ($account['username'] ?? '');
            $account['location'] = is_array($profile)
                ? (string) ($profile['location'] ?? '')
                : '';
            $account['language'] = is_array($profile)
                ? (string) ($profile['language'] ?? 'english')
                : 'english';
            $account['avatar_id'] = is_array($profile)
                ? (int) ($profile['avatar'] ?? 1)
                : 1;
            $account['avatar_name'] = is_array($profile)
                ? $this->avatarName((string) ($profile['avatar_name'] ?? ''))
                : '';
            $account['vp'] = is_array($profile)
                ? max(0, (int) ($profile['vp'] ?? 0))
                : 0;
            $account['dp'] = is_array($profile)
                ? max(0, (int) ($profile['dp'] ?? 0))
                : 0;
            $account['total_votes'] = is_array($profile)
                ? max(0, (int) ($profile['total_votes'] ?? 0))
                : 0;
            $account['groups'] = $this->groups($accountId);
            $account['banned'] = $this->banned($accountId);

            return $account;
        } catch (Throwable) {
            return null;
        }
    }

    public function updateProfile(
        int $accountId,
        string $nickname,
        string $location,
        string $locale,
    ): ProfileUpdateResult {
        if ($accountId <= 0 || !isset(self::CMS_LANGUAGES[$locale])) {
            return ProfileUpdateResult::Failed;
        }

        try {
            $this->cms->transBegin();
            $taken = $this->cms
                ->table('account_data')
                ->where('nickname', $nickname)
                ->where('id !=', $accountId)
                ->limit(1)
                ->countAllResults() > 0;
            if ($taken) {
                $this->cms->transRollback();

                return ProfileUpdateResult::NicknameTaken;
            }

            $updated = $this->cms
                ->table('account_data')
                ->where('id', $accountId)
                ->update([
                    'nickname' => $nickname,
                    'location' => $location,
                    'language' => self::CMS_LANGUAGES[$locale],
                ]);
            if (!$updated || $this->cms->affectedRows() < 0) {
                $this->cms->transRollback();

                return ProfileUpdateResult::Failed;
            }
            $this->cms->transCommit();

            return $this->cms->transStatus() === false
                ? ProfileUpdateResult::Failed
                : ProfileUpdateResult::Updated;
        } catch (Throwable) {
            $this->cms->transRollback();

            return ProfileUpdateResult::Failed;
        }
    }

    public function updateExpansion(int $accountId, int $expansion): bool
    {
        if (
            $accountId <= 0
            || $expansion < 0
            || !$this->emulator->hasColumn('account', 'expansion')
        ) {
            return false;
        }

        try {
            return $this->accounts
                ->table($this->emulator->table('account'))
                ->where($this->emulator->column('account', 'id'), $accountId)
                ->update([
                    $this->emulator->column('account', 'expansion') => $expansion,
                ]);
        } catch (Throwable) {
            return false;
        }
    }

    /** @return list<array{name: string, color: string}> */
    private function groups(int $accountId): array
    {
        $rows = $this->cms
            ->table('acl_account_groups AS membership')
            ->select('groups.name, groups.color')
            ->join('acl_groups AS groups', 'groups.id = membership.group_id')
            ->where('membership.account_id', $accountId)
            ->notLike('groups.name', 'account:', 'after')
            ->orderBy('groups.id', 'ASC')
            ->get()
            ->getResultArray();

        if ($rows === []) {
            $player = $this->cms
                ->table('acl_groups')
                ->select('name, color')
                ->where('id', $this->playerGroupId)
                ->limit(1)
                ->get()
                ->getRowArray();
            if (is_array($player)) {
                $rows[] = $player;
            }
        }

        $groups = [];
        foreach ($rows as $row) {
            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $color = (string) ($row['color'] ?? '');
            $groups[] = [
                'name' => $name,
                'color' => preg_match('/^#[0-9A-Fa-f]{6}$/', $color) === 1
                    ? $color
                    : '',
            ];
        }

        return $groups;
    }

    private function banned(int $accountId): bool
    {
        try {
            return $this->accounts
                ->query($this->emulator->query('get_banned'), [$accountId])
                ->getRowArray() !== null;
        } catch (Throwable) {
            return false;
        }
    }

    private function avatarName(string $name): string
    {
        return preg_match(
            '/^(?:rookie_avatar_[1-9][0-9]*|staff_[1-9][0-9]*)\.(?:gif|jpe?g|png)$/',
            $name,
        ) === 1
            ? $name
            : '';
    }
}
