<?php

namespace FusionGen\Themes;

use CodeIgniter\Database\BaseConnection;
use FusionGen\Assets\AssetUrlGenerator;
use FusionGen\Identity\IdentityService;
use FusionGen\Modules\ModuleManager;
use Throwable;

/** Supplies the compact account summary used by the original theme topbar. */
final class ThemeAccountSummaryReader
{
    /** @var array{online: bool, nickname: string, dp: int, vp: int, avatarUrl: string}|null */
    private ?array $summary = null;

    public function __construct(
        private readonly BaseConnection $database,
        private readonly IdentityService $identity,
        private readonly AssetUrlGenerator $assets,
        private readonly ModuleManager $modules,
    ) {
    }

    /** @return array{online: bool, nickname: string, dp: int, vp: int, avatarUrl: string} */
    public function current(): array
    {
        if ($this->summary !== null) {
            return $this->summary;
        }

        $principal = $this->identity->current();
        if ($principal === null) {
            return $this->summary = $this->offline();
        }

        try {
            $row = $this->database->table('account_data AS profile')
                ->select('profile.nickname, profile.dp, profile.vp, avatars.avatar')
                ->join('avatars', 'avatars.id = profile.avatar', 'left')
                ->where('profile.id', $principal->accountId)
                ->limit(1)
                ->get()
                ->getRowArray();
        } catch (Throwable) {
            $row = null;
        }

        $avatar = is_array($row) ? (string) ($row['avatar'] ?? '') : '';

        return $this->summary = [
            'online' => true,
            'nickname' => is_array($row) && trim((string) ($row['nickname'] ?? '')) !== ''
                ? trim((string) $row['nickname'])
                : $principal->nickname,
            'dp' => max(0, (int) (is_array($row) ? ($row['dp'] ?? 0) : 0)),
            'vp' => max(0, (int) (is_array($row) ? ($row['vp'] ?? 0) : 0)),
            'avatarUrl' => $this->avatarUrl($avatar),
        ];
    }

    private function avatarUrl(string $name): string
    {
        if (
            preg_match(
                '/^(?:rookie_avatar_[1-9][0-9]*|staff_[1-9][0-9]*)\.(?:gif|jpe?g|png)$/',
                $name,
            ) !== 1
        ) {
            return '';
        }

        foreach (['profile', 'ucp'] as $module) {
            try {
                return $this->assets->module($module, 'images/avatar/' . $name);
            } catch (Throwable) {
                try {
                    $this->modules->syncEnabled($module);

                    return $this->assets->module($module, 'images/avatar/' . $name);
                } catch (Throwable) {
                    continue;
                }
            }
        }

        return '';
    }

    /** @return array{online: false, nickname: string, dp: int, vp: int, avatarUrl: string} */
    private function offline(): array
    {
        return [
            'online' => false,
            'nickname' => '',
            'dp' => 0,
            'vp' => 0,
            'avatarUrl' => '',
        ];
    }
}
