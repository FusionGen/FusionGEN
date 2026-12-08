<?php

namespace Modules\Donate\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\Donate\Gateways\PayPalGateway;
use Modules\Donate\Infrastructure\DonationWebhookRepository;
use Modules\Donate\Services\DonationService;
use Psr\Log\LoggerInterface;
use Throwable;

/** Public only to PayPal; every accepted event is authenticated against PayPal's API. */
final class PayPalWebhookController extends Controller
{
    private const MAX_BODY_BYTES = 262144;

    private PayPalGateway $paypal;
    private DonationService $donations;
    private DonationWebhookRepository $webhooks;

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        LoggerInterface $logger,
    ): void {
        parent::initController($request, $response, $logger);
        $this->response->setHeader('Cache-Control', 'no-store, max-age=0');
        $this->paypal = module_service('donate', 'paypalGateway');
        $this->donations = module_service('donate', 'donationService');
        $this->webhooks = module_service('donate', 'webhookRepository');
    }

    public function receive(): ResponseInterface
    {
        $body = (string) $this->request->getBody();
        if ($body === '' || strlen($body) > self::MAX_BODY_BYTES) {
            return $this->response->setStatusCode(400);
        }
        try {
            $event = json_decode($body, true, 32, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return $this->response->setStatusCode(400);
        }
        if (!is_array($event) || !$this->validateData($event, [
            'id' => 'required|min_length[3]|max_length[128]',
            'event_type' => 'required|max_length[100]',
        ])) {
            return $this->response->setStatusCode(400);
        }

        $headers = [
            'transmission_id' => $this->request->getHeaderLine('PayPal-Transmission-Id'),
            'transmission_time' => $this->request->getHeaderLine('PayPal-Transmission-Time'),
            'cert_url' => $this->request->getHeaderLine('PayPal-Cert-Url'),
            'auth_algo' => $this->request->getHeaderLine('PayPal-Auth-Algo'),
            'transmission_sig' => $this->request->getHeaderLine('PayPal-Transmission-Sig'),
        ];
        $token = null;
        try {
            if (!$this->paypal->verifyWebhook($headers, $event)) {
                return $this->response->setStatusCode(400);
            }
            if ($event['event_type'] !== 'PAYMENT.CAPTURE.COMPLETED') {
                return $this->response->setStatusCode(204)->setBody('');
            }
            $resource = $event['resource'] ?? null;
            if (!is_array($resource)) {
                return $this->response->setStatusCode(400);
            }
            $eventId = (string) $event['id'];
            $resourceId = is_string($resource['id'] ?? null) ? $resource['id'] : '';
            $token = $this->webhooks->claimVerified(
                'paypal',
                $eventId,
                (string) $event['event_type'],
                $resourceId,
                $body,
            );
            if ($token === null) {
                return $this->response->setStatusCode(204)->setBody('');
            }
            $this->donations->completeWebhook('paypal', $this->paypal->captureFromWebhook($resource));
            $this->webhooks->markProcessed('paypal', $eventId, $token);
        } catch (Throwable $exception) {
            if (is_string($token)) {
                try {
                    $this->webhooks->markFailed(
                        'paypal',
                        (string) ($event['id'] ?? ''),
                        $token,
                        $exception->getMessage(),
                    );
                } catch (Throwable) {
                    // Preserve the original processing failure for the provider retry.
                }
            }
            log_message('error', 'Verified PayPal webhook processing failed: {message}', [
                'message' => $exception->getMessage(),
            ]);

            return $this->response->setStatusCode(500);
        }

        return $this->response->setStatusCode(204)->setBody('');
    }
}
