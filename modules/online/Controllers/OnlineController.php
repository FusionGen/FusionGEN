<?php

namespace Modules\Online\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Realms\RealmDescriptor;
use FusionGen\Realms\RealmOnlinePlayerReader;
use FusionGen\Realms\RealmRegistry;
use FusionGen\Realms\RealmStatusReader;
use FusionGen\Rendering\SmartyRenderer;
use FusionGen\Themes\ThemePageRenderer;
use FusionGen\Wow\WowCatalog;
use Psr\Log\LoggerInterface;
use RuntimeException;

final class OnlineController extends Controller
{
    private RealmRegistry $realms;
    private RealmStatusReader $status;
    private RealmOnlinePlayerReader $players;
    private WowCatalog $catalog;
    private SmartyRenderer $renderer;
    private ThemePageRenderer $theme;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger,
    ): void {
        parent::initController($request, $response, $logger);
        $this->realms = service('realmRegistry');
        $this->status = service('realmStatusReader');
        $this->players = service('realmOnlinePlayerReader');
        $this->catalog = service('wowCatalog');
        $this->renderer = service('smartyRenderer');
        $this->theme = service('themePageRenderer');
    }

    public function index(): string
    {
        $realms = $this->realms->all();
        $content = $this->renderer->render(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views', 'index.tpl', [
            'realms' => array_map(
                static fn (RealmDescriptor $realm, int $index): array => [
                    'id' => $realm->id,
                    'name' => $realm->name,
                    'contentUrl' => site_url('online/realm/' . $realm->id)
                        . ($index === 0 ? '?open=1' : ''),
                ],
                $realms,
                array_keys($realms),
            ),
            'hasRealms' => $realms !== [],
            'text' => $this->text(),
        ]);

        return $this->theme->render(
            $content,
            (string) lang('Online.title'),
            $this->request->getLocale(),
            scripts: 'js/sort.js',
        );
    }

    public function refresh(): ResponseInterface
    {
        return $this->response
            ->setHeader('Cache-Control', 'no-store')
            ->setBody($this->renderOnline());
    }

    public function realm(int $realmId): ResponseInterface
    {
        $realm = $this->findRealm($realmId);
        if ($realm === null) {
            return $this->response
                ->setStatusCode(404)
                ->setBody($this->failureFragment());
        }

        return $this->response
            ->setHeader('Cache-Control', 'no-store')
            ->setBody($this->renderer->render(
                dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views',
                'realm.tpl',
                [
                    'realm' => $this->presentRealm($realm),
                    'expanded' => $this->request->getGet('open') === '1',
                    'text' => $this->text(),
                ],
            ));
    }

    private function renderOnline(): string
    {
        $realms = array_map(
            fn (RealmDescriptor $realm): array => $this->presentRealm($realm),
            $this->realms->all(),
        );

        return $this->renderer->render(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views', 'players.tpl', [
            'realms' => $realms,
            'hasRealms' => $realms !== [],
            'locale' => $this->request->getLocale(),
            'text' => $this->text(),
        ]);
    }

    private function findRealm(int $realmId): ?RealmDescriptor
    {
        foreach ($this->realms->all() as $realm) {
            if ($realm->id === $realmId) {
                return $realm;
            }
        }

        return null;
    }

    private function failureFragment(): string
    {
        return $this->renderer->render(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views', 'failure.tpl', [
            'message' => (string) lang('Online.loadFailed'),
        ]);
    }

    /**
     * @return array{
     *     name: string,
     *     id: int,
     *     online: bool,
     *     players: list<array<string, int|string>>,
     *     count: int,
     *     hasPlayers: bool
     * }
     */
    private function presentRealm(RealmDescriptor $realm): array
    {
        $online = $this->status->isOnline($realm);
        $players = [];
        if ($online) {
            try {
                foreach ($this->players->players($realm) as $player) {
                    $players[] = [
                        'name' => $player['name'],
                        'level' => $player['level'],
                        'race' => $this->catalog->race($player['race']),
                        'class' => $this->catalog->characterClass($player['class']),
                        'classId' => $player['class'],
                        'location' => $this->catalog->zone($player['zone']),
                        'url' => site_url('character/' . $realm->id . '/' . $player['guid']),
                    ];
                }
            } catch (RuntimeException $exception) {
                log_message(
                    'error',
                    'Online characters for realm {realm} are unavailable: {message}',
                    [
                        'realm' => $realm->id,
                        'message' => $exception->getMessage(),
                    ],
                );
                $online = false;
            }
        }

        return [
            'name' => $realm->name,
            'id' => $realm->id,
            'online' => $online,
            'players' => $players,
            'count' => count($players),
            'hasPlayers' => $players !== [],
        ];
    }

    /** @return array<string, string> */
    private function text(): array
    {
        $keys = [
            'title',
            'character',
            'level',
            'race',
            'class',
            'location',
            'noPlayers',
            'offline',
            'viewProfile',
            'noRealms',
            'onlinePlayers',
            'refresh',
            'loading',
            'loadFailed',
        ];

        return array_combine(
            $keys,
            array_map(
                static fn (string $key): string => (string) lang('Online.' . $key),
                $keys,
            ),
        );
    }
}
