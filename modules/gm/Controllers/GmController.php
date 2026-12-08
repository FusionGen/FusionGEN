<?php

declare(strict_types=1);

namespace Modules\Gm\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Authorization\Permission;
use FusionGen\Realms\RealmRegistry;
use Modules\Admin\Services\AdminPageRenderer;
use Modules\Gm\Infrastructure\AccountBanRepository;
use Modules\Gm\Infrastructure\GmLogRepository;
use Modules\Gm\Infrastructure\TicketRepository;
use Psr\Log\LoggerInterface;
use Throwable;

final class GmController extends Controller
{
    private AccountBanRepository $bans;
    private GmLogRepository $logs;
    private AdminPageRenderer $renderer;
    private RealmRegistry $realms;
    private TicketRepository $tickets;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger,
    ): void {
        parent::initController($request, $response, $logger);
        $this->bans = module_service('gm', 'bans');
        $this->logs = module_service('gm', 'logs');
        $this->tickets = module_service('gm', 'tickets');
        $this->realms = service('realmRegistry');
        $this->renderer = module_service('admin', 'pageRenderer');
    }

    public function index(): string
    {
        $settings = $this->settings();
        $realmCards = [];
        foreach ($this->realms->all() as $realm) {
            try {
                $supported = $this->tickets->supported($realm);
                $count = $supported ? $this->tickets->openCount($realm) : 0;
                $realmCards[] = [
                    'id' => $realm->id,
                    'name' => $realm->name,
                    'emulator' => $realm->emulator,
                    'supported' => $supported,
                    'ticketCount' => $count,
                ];
            } catch (Throwable $exception) {
                log_message('warning', 'Moderator dashboard could not read realm {realm}: {message}', [
                    'realm' => $realm->id,
                    'message' => $exception->getMessage(),
                ]);
                $realmCards[] = [
                    'id' => $realm->id,
                    'name' => $realm->name,
                    'emulator' => $realm->emulator,
                    'supported' => false,
                    'ticketCount' => 0,
                ];
            }
        }

        $logs = $this->decorateLogs($this->logs->latest($settings['log_limit']));

        return $this->renderer->render(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views', 'dashboard.tpl', [
            'realms' => $realmCards,
            'logs' => $logs,
            'hasLogs' => $logs !== [],
            'canViewTickets' => $this->can('view_tickets'),
            'ticketsUrl' => site_url('gm/tickets'),
            'text' => $this->text(),
        ], title: (string) lang('Gm.dashboard'), locale: $this->request->getLocale());
    }

    /** @param list<array<string, mixed>> $logs @return list<array<string, mixed>> */
    private function decorateLogs(array $logs): array
    {
        $accountIds = [];
        $characterIds = [];
        foreach ($logs as $log) {
            $moderator = (int) ($log['mod'] ?? 0);
            if ($moderator > 0) {
                $accountIds[] = $moderator;
            }
            if ((int) ($log['isAcc'] ?? 0) === 1 && ctype_digit((string) ($log['affected'] ?? ''))) {
                $accountIds[] = (int) $log['affected'];
            } elseif (ctype_digit((string) ($log['affected'] ?? ''))) {
                $characterIds[(int) ($log['realm'] ?? 0)][] = (int) $log['affected'];
            }
        }
        $accountNames = $this->bans->accountNames($accountIds);
        $characterNames = [];
        foreach ($characterIds as $realmId => $guids) {
            $realm = $this->realms->find($realmId);
            if ($realm !== null) {
                $characterNames[$realmId] = $this->tickets->characterNames($realm, $guids);
            }
        }

        return array_map(function (array $log) use ($accountNames, $characterNames): array {
            $moderatorId = (int) ($log['mod'] ?? 0);
            $affected = (string) ($log['affected'] ?? '');
            $realmId = (int) ($log['realm'] ?? 0);
            $isAccount = (int) ($log['isAcc'] ?? 0) === 1;
            $affectedLabel = $affected;
            if ($isAccount && ctype_digit($affected)) {
                $affectedLabel = $accountNames[(int) $affected] ?? ('#' . $affected);
            } elseif (ctype_digit($affected)) {
                $affectedLabel = $characterNames[$realmId][(int) $affected] ?? ('#' . $affected);
            }

            $affectedUrl = '';
            if (filter_var($affected, FILTER_VALIDATE_IP) === false) {
                $affectedUrl = $isAccount
                    ? site_url('profile/' . rawurlencode($affected))
                    : site_url('character/' . $realmId . '/' . rawurlencode($affected));
            }

            return $log + [
                'moderatorName' => $accountNames[$moderatorId] ?? ('#' . $moderatorId),
                'affectedLabel' => $affectedLabel,
                'affectedUrl' => $affectedUrl,
                'displayTime' => gmdate('Y-m-d H:i:s', (int) ($log['time'] ?? 0)) . ' UTC',
            ];
        }, $logs);
    }

    /** @return array{log_limit: int} */
    private function settings(): array
    {
        $settings = require dirname(__DIR__)
            . DIRECTORY_SEPARATOR
            . 'Config'
            . DIRECTORY_SEPARATOR
            . 'Settings.php';

        return ['log_limit' => max(10, min(1000, (int) ($settings['log_limit'] ?? 100)))];
    }

    private function can(string $permission): bool
    {
        return service('authorization')->isGranted(new Permission('gm', $permission));
    }

    /** @return array<string, string> */
    private function text(): array
    {
        $keys = [
            'dashboard', 'realm', 'emulator', 'openTickets', 'viewTickets', 'ticketsUnsupported',
            'latestActions', 'action', 'affected', 'moderator', 'ip', 'time', 'noActions',
        ];

        return array_combine($keys, array_map(static fn (string $key): string => (string) lang('Gm.' . $key), $keys));
    }
}
