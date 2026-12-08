<?php

namespace Modules\Donate\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\Donate\Gateways\SellAppGateway;
use Modules\Donate\Infrastructure\DonationWebhookRepository;
use Modules\Donate\Services\DonationService;
use Psr\Log\LoggerInterface;
use Throwable;

final class SellAppWebhookController extends Controller
{
    private const MAX_BODY_BYTES = 262_144;

    private SellAppGateway $sellApp;
    private DonationService $donations;
    private DonationWebhookRepository $webhooks;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger,
    ): void {
        parent::initController($request, $response, $logger);
        $this->response->setHeader('Cache-Control', 'no-store, max-age=0');
        $this->sellApp = module_service('donate', 'sellAppGateway');
        $this->donations = module_service('donate', 'donationService');
        $this->webhooks = module_service('donate', 'webhookRepository');
    }

    public function receive(): ResponseInterface
    {
        $body = (string) $this->request->getBody();
        if ($body === '' || strlen($body) > self::MAX_BODY_BYTES) {
            return $this->response->setStatusCode(400);
        }
        $webhookId = $this->request->getHeaderLine('webhook-id');
        if (!$this->sellApp->verifyWebhook(
            $body,
            $webhookId,
            $this->request->getHeaderLine('webhook-timestamp'),
            $this->request->getHeaderLine('webhook-signature'),
            $this->request->getHeaderLine('Signature'),
        )) {
            return $this->response->setStatusCode(400);
        }
        try {
            $event = json_decode($body, true, 32, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return $this->response->setStatusCode(400);
        }
        if (!is_array($event)) {
            return $this->response->setStatusCode(400);
        }
        $eventId = is_string($event['id'] ?? null) && $event['id'] !== ''
            ? $event['id']
            : 'legacy-' . hash('sha256', $body);
        if ($webhookId !== '' && !hash_equals($webhookId, $eventId)) {
            return $this->response->setStatusCode(400);
        }
        $eventType = is_string($event['event'] ?? null) ? $event['event'] : '';
        $version = is_string($event['version'] ?? null) ? $event['version'] : '';
        if ($eventType !== 'charge.completed' || $version !== '1') {
            return $this->response->setStatusCode(204)->setBody('');
        }
        $resource = is_array($event['data'] ?? null) ? $event['data'] : [];
        $resourceId = is_int($resource['id'] ?? null) || is_string($resource['id'] ?? null)
            ? (string) $resource['id']
            : '';
        $token = null;
        try {
            $token = $this->webhooks->claimVerified(
                'sellapp',
                $eventId,
                $eventType,
                $resourceId,
                $body,
            );
            if ($token === null) {
                return $this->response->setStatusCode(204)->setBody('');
            }
            $this->donations->completeWebhook(
                'sellapp',
                $this->sellApp->captureFromWebhook($resource),
            );
            $this->webhooks->markProcessed('sellapp', $eventId, $token);
        } catch (Throwable $exception) {
            if (is_string($token)) {
                try {
                    $this->webhooks->markFailed('sellapp', $eventId, $token, $exception->getMessage());
                } catch (Throwable) {
                    // Preserve the original processing failure for the provider retry.
                }
            }
            log_message('error', 'Verified SellApp webhook processing failed: {message}', [
                'message' => $exception->getMessage(),
            ]);

            return $this->response->setStatusCode(500);
        }

        return $this->response->setStatusCode(204)->setBody('');
    }
}
