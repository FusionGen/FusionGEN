<?php

namespace Modules\Tooltip\Controllers;

use CodeIgniter\Cache\CacheInterface;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Assets\AssetUrlGenerator;
use FusionGen\Realms\RealmCharacterProfileReader;
use FusionGen\Realms\RealmRegistry;
use FusionGen\Rendering\SmartyRenderer;
use FusionGen\Wow\ItemIconResolver;
use FusionGen\Wow\WowCatalog;
use Modules\Tooltip\Infrastructure\TooltipPresenter;
use Psr\Log\LoggerInterface;
use RuntimeException;

final class TooltipController extends Controller
{
    private const ITEM_TOOLTIP_CACHE_VERSION = 5;
    private const CHARACTER_TOOLTIP_CACHE_VERSION = 4;

    private RealmRegistry $realms;
    private TooltipPresenter $presenter;
    private SmartyRenderer $renderer;
    private CacheInterface $cache;
    private RealmCharacterProfileReader $profiles;
    private WowCatalog $catalog;
    private AssetUrlGenerator $assets;
    private ItemIconResolver $icons;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger,
    ): void {
        parent::initController($request, $response, $logger);
        $this->realms = service('realmRegistry');
        $this->presenter = module_service('tooltip', 'presenter');
        $this->renderer = service('smartyRenderer');
        $this->cache = service('fusionDataCache');
        $this->profiles = service('realmCharacterProfileReader');
        $this->catalog = service('wowCatalog');
        $this->assets = service('assetUrlGenerator');
        $this->icons = service('itemIconResolver');
    }

    public function index(int $realmId, int $itemId): ResponseInterface
    {
        if ($realmId <= 0 || $itemId <= 0) {
            return $this->error(400, 'Tooltip.no_item');
        }

        $realm = $this->realms->find($realmId);
        if ($realm === null) {
            return $this->error(404, 'Tooltip.realm_not_found');
        }

        $transmogId = $this->transmogId();
        if ($transmogId === null) {
            return $this->error(400, 'Tooltip.invalid_transmog');
        }

        $key = 'item_tooltip_v'
            . self::ITEM_TOOLTIP_CACHE_VERSION
            . '_'
            . $realm->cacheIdentity()
            . '_'
            . $itemId
            . '_'
            . $transmogId
            . '_'
            . $this->request->getLocale();
        $cached = $this->cache->get($key);
        if (is_string($cached)) {
            return $this->html($cached);
        }

        try {
            $item = $this->presenter->item($realm, $itemId, $transmogId);
        } catch (\Throwable $exception) {
            log_message('error', 'Tooltip item {item} for realm {realm} is unavailable: {message}', [
                'item' => $itemId,
                'realm' => $realmId,
                'message' => $exception->getMessage(),
            ]);

            return $this->error(503, 'Tooltip.unavailable');
        }
        if ($item === null) {
            return $this->error(404, 'Tooltip.unknown_item');
        }

        $displayItemId = (int) ($item['transmog']['id'] ?? $itemId);
        $html = $this->renderer->render(
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views',
            'tooltip.tpl',
            [
                'item' => $item,
                'iconUrl' => 'https://icons.wowdb.com/retail/large/'
                    . rawurlencode($this->icons->icon($displayItemId, $realm->itemDataEdition()))
                    . '.jpg',
                'text' => $this->text(),
            ],
        );
        $this->cache->save($key, $html, 86_400);

        return $this->html($html);
    }

    public function character(int $realmId, string $identifier): ResponseInterface
    {
        if ($realmId <= 0 || $identifier === '' || mb_strlen($identifier) > 100) {
            return $this->error(400, 'Tooltip.unknown_character');
        }

        $realm = $this->realms->find($realmId);
        if ($realm === null) {
            return $this->error(404, 'Tooltip.realm_not_found');
        }

        $identifierHash = hash('sha256', mb_strtolower($identifier));
        $key = 'character_tooltip_v'
            . self::CHARACTER_TOOLTIP_CACHE_VERSION
            . '_'
            . $realm->cacheIdentity()
            . '_'
            . $identifierHash
            . '_' . $this->request->getLocale();
        $cached = $this->cache->get($key);
        if (is_string($cached)) {
            return $this->html($cached);
        }

        try {
            $profileKey = 'character_profile_v3_'
                . $realm->cacheIdentity()
                . '_'
                . $identifierHash;
            $profile = $this->cache->get($profileKey);
            if (!is_array($profile)) {
                $profile = $this->profiles->profile($realm, $identifier);
                if ($profile !== null) {
                    $this->cache->save($profileKey, $profile, 60);
                }
            }
        } catch (\Throwable $exception) {
            log_message('warning', 'Character tooltip for realm {realm} is unavailable: {message}', [
                'realm' => $realmId,
                'message' => $exception->getMessage(),
            ]);

            return $this->error(503, 'Tooltip.unavailable');
        }
        if ($profile === null) {
            return $this->error(404, 'Tooltip.unknown_character');
        }

        $character = $profile['character'];
        $face = '';
        try {
            $face = $this->assets->module(
                'armory',
                'images/renderer/face/' . (int) ($character['race'] ?? 0)
                    . '_' . (int) ($character['gender'] ?? 0) . '.png',
            );
        } catch (\Throwable) {
        }

        $html = $this->renderer->render(
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views',
            'character_tooltip.tpl',
            [
                'character' => [
                    'name' => (string) ($character['name'] ?? ''),
                    'level' => (int) ($character['level'] ?? 0),
                    'race' => $this->catalog->race((int) ($character['race'] ?? 0)),
                    'class' => $this->catalog->characterClass((int) ($character['class'] ?? 0)),
                    'classId' => (int) ($character['class'] ?? 0),
                    'zone' => $this->catalog->zone((int) ($character['zone'] ?? 0)),
                    'guild' => (string) ($profile['guild']['name'] ?? ''),
                    'realm' => $realm->name,
                    'face' => $face,
                ],
                'levelLabel' => (string) lang('Tooltip.level'),
                'zoneLabel' => (string) lang('Tooltip.zone'),
            ],
        );
        $this->cache->save($key, $html, 300);

        return $this->html($html);
    }

    private function html(string $html): ResponseInterface
    {
        return $this->response
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setContentType('text/html', 'UTF-8')
            ->setBody($html);
    }

    private function error(int $status, string $key): ResponseInterface
    {
        return $this->response
            ->setStatusCode($status)
            ->setContentType('text/plain', 'UTF-8')
            ->setBody((string) lang($key));
    }

    /** @return array<string, string> */
    private function text(): array
    {
        $keys = [
            'heroic', 'account_bound', 'unique_equipped', 'unique', 'armor', 'damage', 'speed',
            'dps', 'holy', 'nature', 'fire',
            'frost', 'shadow', 'arcane', 'durability', 'requires_level', 'classes', 'item_level',
            'races', 'stack_count', 'socket_bonus', 'meta', 'red', 'yellow', 'blue', 'prismatic',
            'hydraulic', 'cogwheel', 'relic_iron', 'relic_blood', 'relic_shadow', 'relic_fel',
            'relic_arcane', 'relic_frost', 'relic_fire', 'relic_water', 'relic_life', 'relic_storm',
            'relic_holy', 'red_punchcard', 'yellow_punchcard', 'blue_punchcard', 'domination',
            'tinker', 'primordial', 'restores', 'increases', 'by', 'unknown_effect', 'transmogrified_to',
            'requires_spell', 'container_slots', 'duration', 'seconds',
        ];

        return array_combine(
            $keys,
            array_map(static fn (string $key): string => (string) lang('Tooltip.' . $key), $keys),
        );
    }

    private function transmogId(): ?int
    {
        $value = $this->request->getGet('transmog');
        if ($value === null || $value === '') {
            return 0;
        }
        if (!is_string($value) || !ctype_digit($value)) {
            return null;
        }

        $id = (int) $value;

        return $id > 0 && $id <= 4_294_967_295 ? $id : null;
    }
}
