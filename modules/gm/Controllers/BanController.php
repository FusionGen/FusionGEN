<?php

declare(strict_types=1);

namespace Modules\Gm\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\Events\Events;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Owner;
use DateTimeImmutable;
use DateTimeZone;
use FusionGen\Authorization\Permission;
use FusionGen\Identity\IdentityService;
use Modules\Admin\Services\AdminPageRenderer;
use Modules\Gm\Infrastructure\AccountBanRepository;
use Modules\Gm\Infrastructure\GmLogRepository;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Throwable;

final class BanController extends Controller
{
    private AccountBanRepository $bans;
    private IdentityService $identity;
    private GmLogRepository $logs;
    private AdminPageRenderer $renderer;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger,
    ): void {
        parent::initController($request, $response, $logger);
        $this->bans = module_service('gm', 'bans');
        $this->logs = module_service('gm', 'logs');
        $this->identity = service('identity');
        $this->renderer = module_service('admin', 'pageRenderer');
    }

    public function index(): string
    {
        $settings = $this->settings();
        $active = $this->decorate($this->bans->bans(true, $settings['ban_list_limit']));
        $expired = $this->decorate($this->bans->bans(false, $settings['ban_list_limit']));

        return $this->renderer->render(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views', 'bans.tpl', [
            'activeBans' => $active,
            'expiredBans' => $expired,
            'hasActiveBans' => $active !== [],
            'hasExpiredBans' => $expired !== [],
            'canManage' => $this->canManage(),
            'supportsIpBans' => $this->bans->supportsIpBans(),
            'banAccountUrl' => site_url('gm/bans/accounts'),
            'banIpUrl' => site_url('gm/bans/ip'),
            'unbanBaseUrl' => site_url('gm/bans/accounts'),
            'minimumDate' => gmdate('Y-m-d'),
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
            'text' => $this->text(),
        ], title: (string) lang('Gm.bans'), locale: $this->request->getLocale());
    }

    public function banAccount(): ResponseInterface
    {
        $input = [
            'username' => trim((string) $this->request->getPost('username')),
            'reason' => trim((string) $this->request->getPost('reason')),
            'expires' => trim((string) $this->request->getPost('expires')),
        ];
        if (!$this->validateData($input, [
            'username' => 'required|max_length[64]|regex_match[/^[A-Za-z0-9_@.-]+$/]',
            'reason' => 'required|max_length[255]',
            'expires' => 'required|valid_date[Y-m-d]',
        ])) {
            return $this->invalid('invalidBan');
        }
        try {
            $account = $this->bans->account($input['username']);
            if ($account === null) {
                return $this->invalid('accountMissing');
            }
            $principal = $this->principal();
            if (
                $account['id'] === config(Owner::class)->accountId
                && $principal->accountId !== $account['id']
            ) {
                return $this->response->setStatusCode(404);
            }
            $expiresAt = $this->expiration($input['expires']);
            $this->bans->banAccount($account['id'], $principal->username, $input['reason'], $expiresAt);
            Events::trigger('gm.accountBanned', $account, $principal, $input['reason'], $expiresAt);
            $this->logs->record(
                (string) lang('Gm.logAccountBanned'),
                $account['id'],
                true,
                0,
                $principal->accountId,
                $this->request->getIPAddress(),
            );

            return $this->success('accountBanned');
        } catch (Throwable $exception) {
            return $this->failure($exception);
        }
    }

    public function unbanAccount(int $accountId): ResponseInterface
    {
        $input = ['confirm' => $this->request->getPost('confirm')];
        if ($accountId <= 0 || !$this->validateData($input, ['confirm' => 'required|in_list[unban]'])) {
            return $this->invalid('confirmationRequired');
        }
        try {
            $principal = $this->principal();
            $this->bans->unbanAccount($accountId);
            Events::trigger('gm.accountUnbanned', $accountId, $principal);
            $this->logs->record(
                (string) lang('Gm.logAccountUnbanned'),
                $accountId,
                true,
                0,
                $principal->accountId,
                $this->request->getIPAddress(),
            );

            return $this->success('accountUnbanned');
        } catch (Throwable $exception) {
            return $this->failure($exception);
        }
    }

    public function banIp(): ResponseInterface
    {
        if (!$this->bans->supportsIpBans()) {
            return $this->invalid('ipBansUnsupported');
        }

        $input = [
            'ip' => trim((string) $this->request->getPost('ip')),
            'reason' => trim((string) $this->request->getPost('reason')),
            'expires' => trim((string) $this->request->getPost('expires')),
        ];
        if (!$this->validateData($input, [
            'ip' => 'required|valid_ip',
            'reason' => 'required|max_length[255]',
            'expires' => 'required|valid_date[Y-m-d]',
        ])) {
            return $this->invalid('invalidBan');
        }
        try {
            $principal = $this->principal();
            $expiresAt = $this->expiration($input['expires']);
            $this->bans->banIp($input['ip'], $principal->username, $input['reason'], $expiresAt);
            Events::trigger('gm.ipBanned', $input['ip'], $principal, $input['reason'], $expiresAt);
            $this->logs->record(
                (string) lang('Gm.logIpBanned'),
                $input['ip'],
                true,
                0,
                $principal->accountId,
                $this->request->getIPAddress(),
            );

            return $this->success('ipBanned');
        } catch (Throwable $exception) {
            return $this->failure($exception);
        }
    }

    /** @param list<array<string, mixed>> $bans @return list<array<string, mixed>> */
    private function decorate(array $bans): array
    {
        $names = $this->bans->accountNames(array_map(static fn (array $ban): int => (int) $ban['id'], $bans));

        return array_map(static function (array $ban) use ($names): array {
            $id = (int) $ban['id'];

            return $ban + [
                'username' => $names[$id] ?? ('#' . $id),
                'profileUrl' => site_url('profile/' . $id),
                'bannedAt' => gmdate('Y-m-d H:i:s', (int) ($ban['bandate'] ?? 0)) . ' UTC',
                'expiresAt' => gmdate('Y-m-d H:i:s', (int) ($ban['unbandate'] ?? 0)) . ' UTC',
            ];
        }, $bans);
    }

    private function expiration(string $date): int
    {
        $expiration = DateTimeImmutable::createFromFormat('!Y-m-d', $date, new DateTimeZone('UTC'));
        if ($expiration === false) {
            throw new RuntimeException('The ban expiration date is invalid.');
        }
        $expiration = $expiration->setTime(23, 59, 59);
        if ($expiration->getTimestamp() <= time()) {
            throw new RuntimeException('The ban expiration date must be in the future.');
        }

        return $expiration->getTimestamp();
    }

    private function principal(): \FusionGen\Identity\Principal
    {
        return $this->identity->current() ?? throw new RuntimeException('The moderator identity is unavailable.');
    }

    /** @return array{ban_list_limit: int} */
    private function settings(): array
    {
        $settings = require dirname(__DIR__)
            . DIRECTORY_SEPARATOR
            . 'Config'
            . DIRECTORY_SEPARATOR
            . 'Settings.php';

        return ['ban_list_limit' => max(10, min(5000, (int) ($settings['ban_list_limit'] ?? 500)))];
    }

    private function canManage(): bool
    {
        return service('authorization')->isGranted(new Permission('gm', 'manage_bans'));
    }

    private function success(string $key): ResponseInterface
    {
        return $this->response->setJSON([
            'ok' => true,
            'message' => (string) lang('Gm.' . $key),
            'csrf' => csrf_hash(),
        ]);
    }

    private function invalid(string $key): ResponseInterface
    {
        return $this->response->setStatusCode(422)->setJSON([
            'ok' => false,
            'message' => (string) lang('Gm.' . $key),
            'csrf' => csrf_hash(),
        ]);
    }

    private function failure(Throwable $exception): ResponseInterface
    {
        log_message('error', 'Moderation ban action failed: {message}', ['message' => $exception->getMessage()]);

        return $this->response->setStatusCode(503)->setJSON([
            'ok' => false,
            'message' => (string) lang('Gm.actionFailed'),
            'csrf' => csrf_hash(),
        ]);
    }

    /** @return array<string, string> */
    private function text(): array
    {
        $keys = [
            'bans', 'banAccount', 'banIp', 'accountName', 'ipAddress', 'banReason', 'expires', 'ban',
            'activeBans', 'expiredBans', 'account', 'bannedAt', 'unbannedAt', 'bannedBy', 'reason',
            'action', 'unban', 'confirmUnban', 'noActiveBans', 'noExpiredBans',
            'actionFailed', 'ipBansUnsupported',
        ];

        return array_combine($keys, array_map(static fn (string $key): string => (string) lang('Gm.' . $key), $keys));
    }
}
