<?php

namespace Modules\Ucp\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use DateTimeImmutable;
use DateTimeZone;
use FusionGen\Audit\AccountActivityEvent;
use FusionGen\Audit\AccountActivityRepository;
use FusionGen\Identity\IdentityService;
use FusionGen\Wow\WowCatalog;
use Modules\Ucp\Infrastructure\UcpAccountRepository;
use Modules\Ucp\Infrastructure\UcpCharacterReader;
use Modules\Ucp\Services\UcpPageRenderer;
use Psr\Log\LoggerInterface;

final class UcpController extends Controller
{
    private IdentityService $identity;
    private UcpAccountRepository $accounts;
    private UcpCharacterReader $characters;
    private UcpPageRenderer $pages;
    private WowCatalog $catalog;
    private AccountActivityRepository $activity;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger,
    ): void {
        parent::initController($request, $response, $logger);
        $this->response
            ->setHeader('Cache-Control', 'private, no-store, max-age=0')
            ->setHeader('Pragma', 'no-cache');
        $this->identity = service('identity');
        $this->accounts = module_service('ucp', 'accounts');
        $this->characters = module_service('ucp', 'characters');
        $this->pages = module_service('ucp', 'pages');
        $this->catalog = service('wowCatalog');
        $this->activity = service('accountActivityRepository');
    }

    public function index(): ResponseInterface|string
    {
        $principal = $this->identity->current();
        if ($principal === null) {
            return $this->response->redirect(site_url('login'));
        }

        $account = $this->accounts->overview($principal->accountId);
        if ($account === null) {
            return $this->response
                ->setStatusCode(503)
                ->setBody((string) lang('Ucp.unavailable'));
        }

        $content = $this->pages->render(
            'overview.tpl',
            (string) lang('Ucp.userPanel'),
            'overview',
            $this->request->getLocale(),
            [
                'account' => $this->account($account),
                'realms' => $this->characters(
                    $this->characters->forAccount($principal->accountId),
                ),
                'activities' => $this->activities($principal->accountId),
                'text' => $this->text(),
            ],
            script: 'js/overview.js',
        );

        return $content;
    }

    /** @param array<string, mixed> $account */
    private function account(array $account): array
    {
        $expansions = lang('WowExpansions.names');
        $expansions = is_array($expansions) ? $expansions : [];
        $expansion = (int) ($account['expansion'] ?? 0);

        return [
            'username' => (string) ($account['username'] ?? ''),
            'nickname' => (string) ($account['nickname'] ?? ''),
            'email' => $this->maskEmail((string) ($account['email'] ?? '')),
            'location' => (string) ($account['location'] ?? ''),
            'status' => (string) lang(
                (bool) ($account['banned'] ?? false)
                    ? 'Ucp.banned'
                    : 'Ucp.active',
            ),
            'memberSince' => $this->date((string) ($account['joindate'] ?? '')),
            'expansion' => is_string($expansions[$expansion] ?? null)
                ? $expansions[$expansion]
                : (string) $expansion,
            'vp' => (int) ($account['vp'] ?? 0),
            'dp' => (int) ($account['dp'] ?? 0),
            'totalVotes' => (int) ($account['total_votes'] ?? 0),
            'groups' => is_array($account['groups'] ?? null)
                ? $account['groups']
                : [],
            'settingsUrl' => site_url('ucp/settings'),
        ];
    }

    /**
     * @param list<array{realmId: int, realmName: string, characters: list<array<string, mixed>>}> $rows
     * @return list<array{realmName: string, characters: list<array<string, mixed>>}>
     */
    private function characters(array $rows): array
    {
        $realms = [];
        foreach ($rows as $realm) {
            $characters = [];
            foreach ($realm['characters'] as $character) {
                $money = max(0, (int) ($character['money'] ?? 0));
                $guid = (int) ($character['guid'] ?? 0);
                $characters[] = [
                    'name' => (string) ($character['name'] ?? ''),
                    'race' => $this->catalog->race(
                        (int) ($character['race'] ?? 0),
                    ),
                    'class' => $this->catalog->characterClass(
                        (int) ($character['class'] ?? 0),
                    ),
                    'classId' => (int) ($character['class'] ?? 0),
                    'level' => (int) ($character['level'] ?? 0),
                    'zone' => $this->catalog->zone((int) ($character['zone'] ?? 0)),
                    'online' => (int) ($character['online'] ?? 0) === 1,
                    'money' => [
                        'gold' => intdiv($money, 10000),
                        'silver' => intdiv($money % 10000, 100),
                        'copper' => $money % 100,
                    ],
                    'url' => $guid > 0
                        ? site_url(
                            'character/' . $realm['realmId'] . '/' . $guid,
                        )
                        : '',
                ];
            }
            $realms[] = [
                'realmName' => $realm['realmName'],
                'characters' => $characters,
            ];
        }

        return $realms;
    }

    private function maskEmail(string $email): string
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return '';
        }

        [$local, $domain] = explode('@', $email, 2);
        $visible = substr($local, 0, 1);
        if (strlen($local) > 1) {
            $visible .= str_repeat('*', min(8, max(3, strlen($local) - 2)));
            $visible .= substr($local, -1);
        }

        return $visible . '@' . $domain;
    }

    private function date(string $value): string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}/', $value) === 1
            ? substr($value, 0, 10)
            : '';
    }

    /** @return list<array{icon: string, title: string, time: string, ip: string}> */
    private function activities(int $accountId): array
    {
        $activities = [];
        foreach ($this->activity->recent($accountId) as $row) {
            $event = AccountActivityEvent::tryFrom((string) ($row['event'] ?? ''));
            if ($event === null) {
                continue;
            }

            $activities[] = [
                'icon' => $this->activityIcon($event),
                'title' => (string) lang($event->languageKey()),
                'time' => $this->activityTime((int) ($row['time'] ?? 0)),
                'ip' => $this->maskIp((string) ($row['ip'] ?? '')),
            ];
        }

        return $activities;
    }

    private function activityIcon(AccountActivityEvent $event): string
    {
        return match ($event) {
            AccountActivityEvent::SignedIn => 'sign-in',
            AccountActivityEvent::SignedOut => 'sign-out',
            AccountActivityEvent::ProfileUpdated => 'user',
            AccountActivityEvent::PasswordChanged => 'key',
            AccountActivityEvent::AvatarChanged => 'picture-o',
            AccountActivityEvent::ExpansionChanged => 'globe',
            AccountActivityEvent::TotpEnabled,
            AccountActivityEvent::TotpDisabled,
            AccountActivityEvent::TotpRecoveryCodeUsed,
            AccountActivityEvent::TotpRecoveryCodesRegenerated => 'shield',
            AccountActivityEvent::AdminPinCreated,
            AccountActivityEvent::AdminPinChanged,
            AccountActivityEvent::AdminPinReset => 'lock',
            AccountActivityEvent::DeviceSessionCreated => 'desktop',
            AccountActivityEvent::DeviceSessionRevoked,
            AccountActivityEvent::OtherDeviceSessionsRevoked => 'sign-out',
        };
    }

    private function activityTime(int $timestamp): string
    {
        if ($timestamp <= 0) {
            return '';
        }

        $timezone = new DateTimeZone(date_default_timezone_get());
        $when = (new DateTimeImmutable('@' . $timestamp))->setTimezone($timezone);
        $today = new DateTimeImmutable('today', $timezone);
        $date = $when->format('Y-m-d');
        $label = match ($date) {
            $today->format('Y-m-d') => (string) lang('Ucp.today'),
            $today->modify('-1 day')->format('Y-m-d') => (string) lang('Ucp.yesterday'),
            default => $date,
        };

        return $label . ', ' . $when->format('H:i');
    }

    private function maskIp(string $ipAddress): string
    {
        if (filter_var($ipAddress, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            $parts = explode('.', $ipAddress);
            $parts[3] = '*';

            return implode('.', $parts);
        }
        if (filter_var($ipAddress, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false) {
            $binary = inet_pton($ipAddress);
            if ($binary === false) {
                return '';
            }
            $groups = array_values(unpack('n8', $binary));

            return implode(':', array_map(
                static fn (int $group): string => dechex($group),
                array_slice($groups, 0, 4),
            )) . ':…';
        }

        return '';
    }

    /** @return array<string, string> */
    private function text(): array
    {
        $keys = [
            'accountOverview',
            'username',
            'nickname',
            'email',
            'password',
            'location',
            'accountStatus',
            'memberSince',
            'accountRank',
            'expansion',
            'votingPoints',
            'donationPoints',
            'totalVotes',
            'edit',
            'characters',
            'race',
            'class',
            'level',
            'zone',
            'money',
            'gold',
            'silver',
            'copper',
            'online',
            'offline',
            'view',
            'recentActivity',
            'activityIp',
            'noRecentActivity',
        ];

        return array_combine(
            $keys,
            array_map(
                static fn (string $key): string => (string) lang('Ucp.' . $key),
                $keys,
            ),
        );
    }
}
