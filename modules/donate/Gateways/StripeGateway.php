<?php

namespace Modules\Donate\Gateways;

use Modules\Donate\Domain\DonationPackage;
use Modules\Donate\Domain\GatewayCapture;
use Modules\Donate\Domain\GatewayCheckout;
use Modules\Donate\Infrastructure\StripeApiClient;

final class StripeGateway implements PaymentGateway, PaymentGatewayPresentation
{
    public function __construct(private readonly StripeApiClient $client)
    {
    }

    public function slug(): string
    {
        return 'stripe';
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
        return 'Stripe';
    }

    public function createCheckout(
        string $reference,
        DonationPackage $package,
        string $description,
        string $returnUrl,
        string $cancelUrl,
    ): GatewayCheckout {
        return $this->client->createSession(
            $reference,
            $package,
            $description,
            $returnUrl,
            $cancelUrl,
        );
    }

    public function capture(string $orderId, string $requestId): GatewayCapture
    {
        return $this->client->captureSession($orderId);
    }

    public function verifyWebhook(string $rawBody, string $signatureHeader): bool
    {
        return $this->client->verifyWebhook($rawBody, $signatureHeader);
    }
}
