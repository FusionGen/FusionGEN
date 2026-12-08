<?php

namespace Modules\Character\Controllers;

use CodeIgniter\Cache\CacheInterface;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Assets\AssetUrlGenerator;
use FusionGen\Modules\ModuleManager;
use FusionGen\Realms\RealmCharacterProfileReader;
use FusionGen\Realms\RealmRegistry;
use FusionGen\Rendering\SmartyRenderer;
use FusionGen\Themes\ThemePageRenderer;
use FusionGen\Wow\ItemIconResolver;
use FusionGen\Wow\WowCatalog;
use Psr\Log\LoggerInterface;
use Throwable;

final class CharacterController extends Controller
{
    private RealmRegistry $realms;
    private RealmCharacterProfileReader $profiles;
    private ItemIconResolver $icons;
    private WowCatalog $catalog;
    private SmartyRenderer $smarty;
    private ThemePageRenderer $theme;
    private AssetUrlGenerator $assets;
    private ModuleManager $modules;
    private CacheInterface $cache;
    private bool $assetsSynchronized = false;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger): void
    {
        parent::initController($request, $response, $logger);

        $this->realms = service('realmRegistry');
        $this->profiles = service('realmCharacterProfileReader');
        $this->icons = service('itemIconResolver');
        $this->catalog = service('wowCatalog');
        $this->smarty = service('smartyRenderer');
        $this->theme = service('themePageRenderer');
        $this->assets = service('assetUrlGenerator');
        $this->modules = service('moduleManager');
        $this->cache = service('fusionDataCache');
    }

    public function show(int $realmId, string $identifier): ResponseInterface|string
    {
        $realm = $this->realms->find($realmId);
        if ($realm === null) {
            return $this->error(404, 'Character.doesnt_exist');
        }

        $cacheKey = 'character_profile_v5_'
            . $realm->cacheIdentity()
            . '_'
            . hash('sha256', mb_strtolower($identifier));
        $profile = $this->cache->get($cacheKey);
        if (!is_array($profile)) {
            try {
                $profile = $this->profiles->profile($realm, $identifier);
            } catch (Throwable) {
                return $this->error(503, 'Character.unavailable');
            }
            if ($profile !== null) {
                $this->cache->save($cacheKey, $profile, 60);
            }
        }

        if ($profile === null) {
            return $this->error(404, 'Character.doesnt_exist_long');
        }

        $character = $profile['character'];
        $text = $this->text();
        $content = $this->smarty->render(
            dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views',
            'show.tpl',
            [
                'character' => [
                    'name' => (string) ($character['name'] ?? ''),
                    'level' => (int) ($character['level'] ?? 0),
                    'raceId' => (int) ($character['race'] ?? 0),
                    'classId' => (int) ($character['class'] ?? 0),
                    'tooltipUrl' => site_url(
                        'character-tooltip/' . $realmId . '/' . rawurlencode($identifier),
                    ),
                    'race' => $this->catalog->race((int) ($character['race'] ?? 0)),
                    'class' => $this->catalog->characterClass((int) ($character['class'] ?? 0)),
                    'zone' => $this->catalog->zone((int) ($character['zone'] ?? 0)),
                    'face' => $this->asset(
                        'images/renderer/face/' . (int) ($character['race'] ?? 0) . '_' . (int) ($character['gender'] ?? 0) . '.png',
                    ),
                    'guild' => $profile['guild'],
                    'realm' => $realm->name,
                    'stats' => $profile['stats'],
                    'attributes' => $this->attributes($profile['stats'], $text),
                    'pvp' => $this->pvp($character, $realm->expansion),
                ],
                'items' => $this->items($profile['items'], $realmId, $realm->itemDataEdition()),
                'text' => $text,
            ],
        );

        return $this->theme->render(
            $content,
            (string) ($character['name'] ?? lang('Character.doesnt_exist')),
            $this->request->getLocale(),
            styles: 'css/character.css',
        );
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return array<string, array{url: string, icon: string, tooltipUrl: string, equipped: bool, transmogrified: bool}>
     */
    private function items(array $rows, int $realmId, int $expansion): array
    {
        $slots = [
            'head', 'neck', 'shoulders', 'body', 'chest', 'waist', 'legs', 'feet', 'wrists', 'hands',
            'finger1', 'finger2', 'trinket1', 'trinket2', 'back', 'mainhand', 'offhand', 'ranged', 'tabard',
        ];
        $items = [];

        foreach ($slots as $slot) {
            $items[$slot] = [
                'url' => '',
                'icon' => $this->asset('images/armory/default/' . preg_replace('/[12]$/', '', $slot) . '.gif'),
                'tooltipUrl' => '',
                'equipped' => false,
                'transmogrified' => false,
            ];
        }

        foreach ($rows as $row) {
            $slot = $slots[(int) ($row['slot'] ?? -1)] ?? null;
            $itemId = (int) ($row['itemEntry'] ?? 0);
            $transmogId = (int) ($row['transmogId'] ?? 0);
            if ($slot === null || $itemId <= 0) {
                continue;
            }

            $displayItemId = $transmogId > 0 ? $transmogId : $itemId;
            $items[$slot] = [
                'url' => site_url('item/' . $realmId . '/' . $itemId),
                'icon' => 'https://icons.wowdb.com/retail/large/'
                    . rawurlencode($this->icons->icon($displayItemId, $expansion))
                    . '.jpg',
                'tooltipUrl' => site_url('tooltip/' . $realmId . '/' . $itemId)
                    . ($transmogId > 0 ? '?transmog=' . $transmogId : ''),
                'equipped' => true,
                'transmogrified' => $transmogId > 0,
            ];
        }

        return $items;
    }

    private function asset(string $path): string
    {
        try {
            return $this->assets->module('armory', $path);
        } catch (Throwable) {
            if ($this->assetsSynchronized) {
                return '';
            }

            $this->assetsSynchronized = true;
            try {
                $this->modules->syncEnabled('armory');

                return $this->assets->module('armory', $path);
            } catch (Throwable) {
                return '';
            }
        }
    }

    private function error(int $status, string $key): ResponseInterface
    {
        $message = (string) lang($key);

        return $this->response
            ->setStatusCode($status)
            ->setHeader('Cache-Control', 'private, no-store, max-age=0')
            ->setBody(service('errorPageRenderer')->render(
                $status,
                $message,
                $message,
                $message,
                site_url('/'),
                (string) lang('Error.buttonHome'),
                $this->request->getLocale(),
            ));
    }

    /**
     * @param array<string, mixed> $stats
     * @param array<string, string> $text
     * @return list<array{label: string, value: mixed}>
     */
    private function attributes(array $stats, array $text): array
    {
        $labels = [
            'strength' => 'str',
            'agility' => 'agi',
            'stamina' => 'sta',
            'intellect' => 'int',
            'spirit' => 'spirit',
            'armor' => 'armor',
            'attackPower' => 'ap',
            'spellPower' => 'sp',
            'resilience' => 'res',
            'blockPct' => 'block',
            'dodgePct' => 'dodge',
            'parryPct' => 'parry',
            'critPct' => 'crit',
            'rangedCritPct' => 'ranged_crit',
            'spellCritPct' => 'spell_crit',
        ];
        $attributes = [];
        foreach ($labels as $field => $label) {
            if (array_key_exists($field, $stats)) {
                $attributes[] = [
                    'label' => $text[$label],
                    'value' => $stats[$field] ?? $text['unknown'],
                ];
            }
        }

        return $attributes;
    }

    /**
     * @param array<string, mixed> $character
     * @return array{kills: int|null, honor: int|null, arena: int|null, showHonor: bool, showArena: bool}
     */
    private function pvp(array $character, int $expansion): array
    {
        $hasExpansionCurrencies = $expansion > 0;

        return [
            'kills' => $this->nonNegativeInteger($character['totalKills'] ?? null),
            'honor' => $this->nonNegativeInteger($character['totalHonorPoints'] ?? null),
            'arena' => $this->nonNegativeInteger($character['arenaPoints'] ?? null),
            'showHonor' => $hasExpansionCurrencies
                && array_key_exists('totalHonorPoints', $character),
            'showArena' => $hasExpansionCurrencies
                && array_key_exists('arenaPoints', $character),
        ];
    }

    private function nonNegativeInteger(mixed $value): ?int
    {
        if (!is_int($value) && !(is_string($value) && ctype_digit($value))) {
            return null;
        }

        $value = (int) $value;

        return $value >= 0 ? $value : null;
    }

    /** @return array<string, string> */
    private function text(): array
    {
        $keys = [
            'attributes', 'pvp', 'str', 'agi', 'sta', 'int', 'spirit', 'armor', 'block', 'dodge', 'parry',
            'crit', 'ranged_crit', 'spell_crit', 'ap', 'sp', 'res', 'kills', 'honor', 'arena', 'unknown',
            'equipment', 'health', 'power', 'zone',
        ];

        return array_combine(
            $keys,
            array_map(static fn (string $key): string => (string) lang('Character.' . $key), $keys),
        );
    }
}
