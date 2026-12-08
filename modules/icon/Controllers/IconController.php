<?php

namespace Modules\Icon\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use FusionGen\Realms\RealmRegistry;
use FusionGen\Wow\ItemIconResolver;
use Psr\Log\LoggerInterface;

final class IconController extends Controller
{
    private RealmRegistry $realms;
    private ItemIconResolver $icons;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger,
    ): void {
        parent::initController($request, $response, $logger);
        $this->realms = service('realmRegistry');
        $this->icons = service('itemIconResolver');
    }

    public function get(string $realmId, string $itemId): ResponseInterface
    {
        $realm = $this->positiveInteger($realmId);
        $item = $this->positiveInteger($itemId);
        if ($realm === null || $item === null) {
            return $this->emptyResponse(400);
        }
        $descriptor = $this->realms->find($realm);
        if ($descriptor === null) {
            return $this->emptyResponse(404);
        }

        return $this->response
            ->setHeader('Cache-Control', 'public, max-age=300')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setContentType('text/plain', 'UTF-8')
            ->setBody($this->icons->icon($item, $descriptor->itemDataEdition()));
    }

    private function emptyResponse(int $statusCode): ResponseInterface
    {
        return $this->response
            ->setStatusCode($statusCode)
            ->setHeader('Cache-Control', 'private, no-store, max-age=0')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setContentType('text/plain', 'UTF-8')
            ->setBody('');
    }

    private function positiveInteger(string $value): ?int
    {
        if (
            $value === ''
            || strlen($value) > 10
            || !ctype_digit($value)
        ) {
            return null;
        }

        $integer = (int) $value;

        return $integer > 0 && $integer <= 4_294_967_295
            ? $integer
            : null;
    }
}
