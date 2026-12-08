<?php

namespace Modules\Item\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Realms\RealmItemTemplateReader;
use FusionGen\Realms\RealmRegistry;
use FusionGen\Rendering\SmartyRenderer;
use FusionGen\Themes\ThemePageRenderer;
use FusionGen\Wow\ItemIconResolver;
use Psr\Log\LoggerInterface;
use RuntimeException;

final class ItemController extends Controller
{
    private RealmRegistry $realms;
    private RealmItemTemplateReader $items;
    private ItemIconResolver $icons;
    private SmartyRenderer $renderer;
    private ThemePageRenderer $theme;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger,
    ): void {
        parent::initController($request, $response, $logger);
        $this->realms = service('realmRegistry');
        $this->items = service('realmItemTemplateReader');
        $this->icons = service('itemIconResolver');
        $this->renderer = service('smartyRenderer');
        $this->theme = service('themePageRenderer');
    }

    public function show(int $realmId, int $itemId): ResponseInterface|string
    {
        if ($realmId <= 0 || $itemId <= 0) {
            return $this->error(400, 'Item.no_item');
        }
        $realm = $this->realms->find($realmId);
        if ($realm === null) {
            return $this->error(404, 'Item.realm_not_found');
        }

        try {
            $item = $this->items->item($realm, $itemId);
        } catch (RuntimeException $exception) {
            log_message('error', 'Item {item} for realm {realm} is unavailable: {message}', [
                'item' => $itemId,
                'realm' => $realmId,
                'message' => $exception->getMessage(),
            ]);

            return $this->error(503, 'Item.unavailable');
        }
        if ($item === null) {
            return $this->error(404, 'Item.unknown_item');
        }

        $name = is_string($item['name'] ?? null)
            ? preg_replace('/\\|c[0-9a-f]{8}|\\|r/i', '', $item['name'])
            : null;
        $title = is_string($name) && $name !== '' ? $name : (string) lang('Item.view_item');
        $content = $this->renderer->render(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views', 'item.tpl', [
            'iconUrl' => 'https://icons.wowdb.com/retail/large/'
                . rawurlencode($this->icons->icon($itemId, $realm->itemDataEdition()))
                . '.jpg',
            'tooltipUrl' => site_url('tooltip/' . $realmId . '/' . $itemId),
            'text' => ['loading' => (string) lang('Item.loading')],
        ]);

        return $this->theme->render(
            $content,
            $title,
            $this->request->getLocale(),
            scripts: 'js/item.js',
        );
    }

    private function error(int $status, string $key): ResponseInterface
    {
        return $this->response
            ->setStatusCode($status)
            ->setContentType('text/plain', 'UTF-8')
            ->setBody((string) lang($key));
    }
}
