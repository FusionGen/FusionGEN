<?php

namespace Modules\SideboxInfoLogin\Infrastructure;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\BaseResult;
use Config\Authentication;
use FusionGen\Emulators\EmulatorRegistry;
use FusionGen\Identity\Principal;
use FusionGen\Realms\RealmRegistry;
use Throwable;

/** Reads a signed-in account's own points and emulator-mapped last IP. */
final class AccountInfoReader
{
    public function __construct(
        private readonly BaseConnection $cms,
        private readonly BaseConnection $accounts,
        private readonly RealmRegistry $realms,
        private readonly Authentication $authentication,
    ) {
    }

    /** @return array{vp: int, dp: int, lastIp: string} */
    public function read(Principal $principal): array
    {
        $info = ['vp' => 0, 'dp' => 0, 'lastIp' => ''];
        try {
            $pointsResult = $this->cms->table('account_data')
                ->select('*')
                ->where('id', $principal->accountId)
                ->limit(1)
                ->get();
            $points = $pointsResult instanceof BaseResult
                ? $pointsResult->getRowArray()
                : null;
            if (is_array($points)) {
                $info['vp'] = max(0, (int) ($points['vp'] ?? 0));
                $info['dp'] = max(0, (int) ($points['dp'] ?? 0));
            }

            $realm = $this->realms->authenticationRealm($this->authentication->realmId);
            if ($realm === null) {
                return $info;
            }
            $accountResult = $this->accounts->query(
                EmulatorRegistry::for($realm->emulator)->query('account_by_id'),
                [$principal->accountId],
            );
            $account = $accountResult instanceof BaseResult
                ? $accountResult->getRowArray()
                : null;
            $lastIp = is_array($account) ? ($account['last_ip'] ?? null) : null;
            if (is_string($lastIp) && filter_var($lastIp, FILTER_VALIDATE_IP)) {
                $info['lastIp'] = $lastIp;
            }
        } catch (Throwable) {
            // Sideboxes are optional; unavailable realm data must not break the page.
        }

        return $info;
    }
}
