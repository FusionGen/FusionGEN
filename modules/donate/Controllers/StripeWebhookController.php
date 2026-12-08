<?php

namespace Modules\Donate\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\Donate\Gateways\StripeGateway;
use Modules\Donate\Infrastructure\DonationWebhookRepository;
use Modules\Donate\Services\DonationService;
use Psr\Log\LoggerInterface;
use Throwable;

final class StripeWebhookController extends Controller
{
    private const MAX_BODY_BYTES = 262_144;

    private StripeGateway $stripe;
    private DonationService $donations;
    private DonationWebhookRepository $webhooks;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger,
    ): void {
        parent::initController($request, $response, $logger);
        $this->response->setHeader('Cache-Control', 'no-store, max-age=0');
        $this->stripe = module_service('donate', 'stripeGateway');
        $this->donations = module_service('donate', 'donationService');
        $this->webhooks = module_service('donate', 'webhookRepository');
    }

    public function receive(): ResponseInterface
    {
        $body = (string) $this->request->getBody();
        if ($body === '' || strlen($body) > self::MAX_BODY_BYTES) {
            return $this->response->setStatusCode(400);
        }
        if (!$this->stripe->verifyWebhook($body, $this->request->getHeaderLine('Stripe-Signature'))) {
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
        $eventId = is_string($event['id'] ?? null) ? $event['id'] : '';
        $eventType = is_string($event['type'] ?? null) ? $event['type'] : '';
        if (!in_array($eventType, [
            'checkout.session.completed',
            'checkout.session.async_payment_succeeded',
        ], true)) {
            return $this->response->setStatusCode(204)->setBody('');
        }
        $resource = is_array($event['data']['object'] ?? null) ? $event['data']['object'] : [];
        $sessionId = is_string($resource['id'] ?? null) ? $resource['id'] : '';
        if (($resource['payment_status'] ?? null) !== 'paid') {
            return $this->response->setStatusCode(204)->setBody('');
        }
        $token = null;
        try {
            $token = $this->webhooks->claimVerified(
                'stripe',
                $eventId,
                $eventType,
                $sessionId,
                $body,
            );
            if ($token === null) {
                return $this->response->setStatusCode(204)->setBody('');
            }
            $this->donations->completeWebhook('stripe', $this->stripe->capture($sessionId, $eventId));
            $this->webhooks->markProcessed('stripe', $eventId, $token);
        } catch (Throwable $exception) {
            if (is_string($token)) {
                try {
                    $this->webhooks->markFailed('stripe', $eventId, $token, $exception->getMessage());
                } catch (Throwable) {
                    // Preserve the original processing failure for the provider retry.
                }
            }
            log_message('error', 'Verified Stripe webhook processing failed: {message}', [
                'message' => $exception->getMessage(),
            ]);

            return $this->response->setStatusCode(500);
        }

        return $this->response->setStatusCode(204)->setBody('');
    }
}
