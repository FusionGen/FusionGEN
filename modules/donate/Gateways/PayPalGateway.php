<?php

namespace Modules\Donate\Gateways;

use Modules\Donate\Domain\DonationPackage;
use Modules\Donate\Domain\GatewayCapture;
use Modules\Donate\Domain\GatewayCheckout;
use Modules\Donate\Infrastructure\PayPalApiClient;

final class PayPalGateway implements PaymentGateway, PaymentGatewayPresentation
{
    public function __construct(private readonly PayPalApiClient $client)
    {
    }

    public function slug(): string
    {
        return 'paypal';
    }

    public function isEnabled(): bool
    {
        return $this->client->isEnabled();
    }

    public function currency(): string
    {
        return $this->client->currency();
    }

    public function currencySign(): string
    {
        return $this->client->currencySign();
    }

    public function displayName(): string
    {
        return 'PayPal';
    }

    public function createCheckout(
        string $reference,
        DonationPackage $package,
        string $description,
        string $returnUrl,
        string $cancelUrl,
    ): GatewayCheckout {
        return $this->client->createOrder(
            $reference,
            $package,
            $description,
            $returnUrl,
            $cancelUrl,
        );
    }

    public function capture(string $orderId, string $requestId): GatewayCapture
    {
        return $this->client->captureOrder($orderId, $requestId);
    }

    /** @param array<string, string> $headers
     *  @param array<string, mixed> $event
     */
    public function verifyWebhook(array $headers, array $event): bool
    {
        return $this->client->verifyWebhook($headers, $event);
    }

    /** @param array<string, mixed> $resource */
    public function captureFromWebhook(array $resource): GatewayCapture
    {
        return $this->client->captureFromWebhook($resource);
    }
}
