<?php

namespace Modules\Profile\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Assets\AssetUrlGenerator;
use FusionGen\Authorization\AuthorizationService;
use FusionGen\Authorization\Permission;
use FusionGen\Identity\IdentityService;
use FusionGen\Modules\ModuleManager;
use FusionGen\Rendering\SmartyRenderer;
use FusionGen\Themes\ThemePageRenderer;
use FusionGen\Wow\WowCatalog;
use Modules\Profile\Infrastructure\AccountProfileReader;
use Psr\Log\LoggerInterface;
use Throwable;

final class ProfileController extends Controller
{
    private IdentityService $identity;
    private AuthorizationService $authorization;
    private AccountProfileReader $profiles;
    private WowCatalog $catalog;
    private SmartyRenderer $smarty;
    private ThemePageRenderer $theme;
    private AssetUrlGenerator $assets;
    private ModuleManager $modules;
    private bool $assetsSynchronized = false;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger): void
    {
        parent::initController($request, $response, $logger);

        $this->identity = service('identity');
        $this->authorization = service('authorization');
        $this->profiles = module_service('profile', 'reader');
        $this->catalog = service('wowCatalog');
        $this->smarty = service('smartyRenderer');
        $this->theme = service('themePageRenderer');
        $this->assets = service('assetUrlGenerator');
        $this->modules = service('moduleManager');
    }

    public function current(): ResponseInterface
    {
        $principal = $this->identity->current();
        if ($principal === null) {
            return $this->error(404, 'Profile.doesnt_exist_long');
        }

        return $this->response->redirect(site_url('profile/' . $principal->accountId));
    }

    public function show(int $accountId): ResponseInterface|string
    {
        if ($accountId <= 0) {
            return $this->error(404, 'Profile.doesnt_exist_long');
        }

        try {
            $profile = $this->profiles->profile($accountId);
        } catch (Throwable) {
            return $this->error(503, 'Profile.unavailable');
        }

        if ($profile === null) {
            return $this->error(404, 'Profile.doesnt_exist_long');
        }

        $account = $profile['account'];
        $content = $this->smarty->render(
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views',
            'show.tpl',
            [
                'account' => [
                    'nickname' => (string) ($account['nickname'] ?? ''),
                    'status' => (string) lang((bool) ($account['banned'] ?? false) ? 'Profile.banned' : 'Profile.active'),
                    'memberSince' => $this->date((string) ($account['joindate'] ?? '')),
                    'location' => (string) ($account['location'] ?? ''),
                    'groups' => $profile['groups'],
                    'groupNames' => implode(', ', $profile['groups']),
                    'avatarUrl' => $this->avatar((string) ($account['avatar'] ?? '')),
                ],
                'realms' => $this->characters($profile['characters']),
                'showCharInfos' => $this->authorization->isGranted(new Permission('profile', 'viewCharInfos')),
                'text' => $this->text(),
            ],
        );

        return $this->theme->render($content, (string) ($account['nickname'] ?? lang('Profile.doesnt_exist')), $this->request->getLocale());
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
                $guid = (int) ($character['guid'] ?? 0);
                $money = max(0, (int) ($character['money'] ?? 0));
                $characters[] = [
                    'name' => (string) ($character['name'] ?? ''),
                    'race' => $this->catalog->race((int) ($character['race'] ?? 0)),
                    'class' => $this->catalog->characterClass((int) ($character['class'] ?? 0)),
                    'classId' => (int) ($character['class'] ?? 0),
                    'level' => (int) ($character['level'] ?? 0),
                    'zone' => $this->catalog->zone((int) ($character['zone'] ?? 0)),
                    'online' => (int) ($character['online'] ?? 0) === 1,
                    'money' => $this->money($money),
                    'url' => $guid > 0 ? site_url('character/' . $realm['realmId'] . '/' . $guid) : '',
                ];
            }
            $realms[] = ['realmName' => $realm['realmName'], 'characters' => $characters];
        }

        return $realms;
    }

    /** @return array{gold: int, silver: int, copper: int} */
    private function money(int $copper): array
    {
        return [
            'gold' => intdiv($copper, 10000),
            'silver' => intdiv($copper % 10000, 100),
            'copper' => $copper % 100,
        ];
    }

    private function date(string $value): string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}/', $value) === 1 ? substr($value, 0, 10) : '';
    }

    private function avatar(string $name): string
    {
        if (
            preg_match(
                '/^(?:rookie_avatar|staff)_[1-9][0-9]*\.(?:gif|jpe?g|png)$/',
                $name,
            ) !== 1
        ) {
            return '';
        }

        try {
            return $this->assets->module('profile', 'images/avatar/' . $name);
        } catch (Throwable) {
            if ($this->assetsSynchronized) {
                return '';
            }

            $this->assetsSynchronized = true;
            try {
                $this->modules->syncEnabled('profile');

                return $this->assets->module(
                    'profile',
                    'images/avatar/' . $name,
                );
            } catch (Throwable) {
                return '';
            }
        }
    }

    /** @return array<string, string> */
    private function text(): array
    {
        $keys = [
            'name',
            'nickname',
            'location',
            'account_status',
            'member_since',
            'account_rank',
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
        ];

        return array_combine(
            $keys,
            array_map(static fn (string $key): string => (string) lang('Profile.' . $key), $keys),
        );
    }

    private function error(int $status, string $key): ResponseInterface
    {
        return $this->response->setStatusCode($status)->setContentType('text/plain', 'UTF-8')->setBody((string) lang($key));
    }
}
