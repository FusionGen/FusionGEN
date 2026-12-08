<?php

namespace Modules\Armory\Controllers;

use CodeIgniter\Cache\CacheInterface;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Realms\RealmRegistry;
use FusionGen\Rendering\SmartyRenderer;
use FusionGen\Themes\ThemePageRenderer;
use FusionGen\Wow\WowCatalog;
use Psr\Log\LoggerInterface;
use Throwable;

final class ArmoryController extends Controller
{
    private const PAGE_SIZE = 50;
    private const MAX_OFFSET = 500;
    private const CACHE_TTL = 30;

    private RealmRegistry $realms;
    private SmartyRenderer $smarty;
    private ThemePageRenderer $theme;
    private CacheInterface $cache;
    private WowCatalog $catalog;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger,
    ): void {
        parent::initController($request, $response, $logger);

        $this->realms = service('realmRegistry');
        $this->smarty = service('smartyRenderer');
        $this->theme = service('themePageRenderer');
        $this->cache = service('fusionDataCache');
        $this->catalog = service('wowCatalog');
    }

    public function index(): string
    {
        $realms = array_map(
            static fn ($realm): array => ['id' => $realm->id, 'name' => $realm->name],
            $this->realms->all(),
        );

        $content = $this->smarty->render(
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views',
            'index.tpl',
            [
                'realms' => $realms,
                'searchUrl' => site_url('armory/search'),
                'text' => [
                    'title' => (string) lang('Armory.search_headline'),
                    'placeholder' => (string) lang('Armory.search_placeholder'),
                    'search' => (string) lang('Armory.search_button'),
                    'characters' => (string) lang('Armory.characters'),
                    'guilds' => (string) lang('Armory.guilds'),
                    'items' => (string) lang('Armory.items'),
                    'empty' => (string) lang('Armory.no_results'),
                    'unavailable' => (string) lang('Armory.search_unavailable'),
                ],
            ],
        );

        return $this->theme->render(
            $content,
            (string) lang('Armory.search_title'),
            $this->request->getLocale(),
            scripts: 'js/search.js',
        );
    }

    public function search(): ResponseInterface
    {
        $input = [
            'realm' => (string) $this->request->getGet('realm'),
            'type' => (string) $this->request->getGet('type'),
            'search' => trim((string) $this->request->getGet('search')),
            'offset' => (string) $this->request->getGet('offset'),
        ];

        if (!$this->validateData($input, [
            'realm' => 'required|is_natural_no_zero',
            'type' => 'required|in_list[characters,guilds,items]',
            'search' => 'required|min_length[2]|max_length[100]',
            'offset' => 'permit_empty|is_natural',
        ])) {
            return $this->json([], 422);
        }

        $realm = $this->realms->find((int) $input['realm']);
        if ($realm === null) {
            return $this->json([], 404);
        }

        $offset = min((int) $input['offset'], self::MAX_OFFSET);
        $key = 'armory_search_' . hash('sha256', implode('|', [
            $realm->cacheIdentity(),
            $input['type'],
            $input['search'],
            $offset,
        ]));
        $cached = $this->cache->get($key);
        if (is_array($cached)) {
            return $this->json($cached);
        }

        try {
            $rows = module_service('armory', 'search')->find(
                $realm,
                $input['type'],
                $input['search'],
                self::PAGE_SIZE,
                $offset,
            );
            $results = $this->present($rows, $input['type'], $realm->id);
            $this->cache->save($key, $results, self::CACHE_TTL);

            return $this->json($results);
        } catch (Throwable) {
            return $this->json([], 503);
        }
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<array{label: string, details: string, url: string, classId: int}>
     */
    private function present(array $rows, string $type, int $realmId): array
    {
        $results = [];

        foreach ($rows as $row) {
            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $id = (int) ($row['id'] ?? 0);
            $result = ['label' => $name, 'details' => '', 'url' => '', 'classId' => 0];

            if ($type === 'characters' && $id > 0) {
                $result['url'] = site_url('character/' . $realmId . '/' . rawurlencode($name));
                $result['classId'] = (int) ($row['class'] ?? 0);
                $result['details'] = (string) lang('Armory.level') . ': ' . (int) ($row['level'] ?? 0)
                    . ' · ' . (string) lang('Armory.zone') . ': '
                    . $this->catalog->zone((int) ($row['zone'] ?? 0));
            } elseif ($type === 'items' && $id > 0) {
                $result['url'] = site_url('item/' . $realmId . '/' . $id);
                $result['details'] = (string) lang('Armory.level') . ': ' . (int) ($row['level'] ?? 0)
                    . ' · ' . (string) lang('Armory.required') . ': ' . (int) ($row['required'] ?? 0);
            } elseif ($type === 'guilds') {
                $result['details'] = (string) lang('Armory.members') . ': ' . (int) ($row['members'] ?? 0);
                $leader = trim((string) ($row['leader'] ?? ''));
                if ($leader !== '') {
                    $result['details'] .= ' · ' . (string) lang('Armory.owner') . ': ' . $leader;
                }
                if ($id > 0) {
                    $result['url'] = site_url('guild/' . $realmId . '/' . $id);
                }
            }

            $results[] = $result;
        }

        return $results;
    }

    /** @param list<array{label: string, details: string, url: string, classId: int}> $results */
    private function json(array $results, int $status = 200): ResponseInterface
    {
        return $this->response
            ->setStatusCode($status)
            ->setJSON(['data' => $results], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_SLASHES);
    }
}
