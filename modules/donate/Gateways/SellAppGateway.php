<?php

namespace Modules\Donate\Gateways;

use Modules\Donate\Domain\DonationPackage;
use Modules\Donate\Domain\GatewayCapture;
use Modules\Donate\Domain\GatewayCheckout;
use Modules\Donate\Infrastructure\SellAppApiClient;
use RuntimeException;

final class SellAppGateway implements
    CustomerPaymentGateway,
    PaymentGatewayPresentation,
    WebhookCompletionGateway
{
    public function __construct(private readonly SellAppApiClient $client)
    {
    }

    public function slug(): string
    {
        return 'sellapp';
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
        return 'SellApp Crypto';
    }

    public function createCheckout(
        string $reference,
        DonationPackage $package,
        string $description,
        string $returnUrl,
        string $cancelUrl,
    ): GatewayCheckout {
        throw new RuntimeException('SellApp requires a verified account email.');
    }

    public function createCustomerCheckout(
        string $reference,
        DonationPackage $package,
        string $description,
        string $returnUrl,
        string $cancelUrl,
        string $customerEmail,
        string $locale,
    ): GatewayCheckout {
        return $this->client->createCharge(
            $reference,
            $package,
            $description,
            $returnUrl,
            $cancelUrl,
            $customerEmail,
            $locale,
        );
    }

    public function capture(string $orderId, string $requestId): GatewayCapture
    {
        throw new RuntimeException('SellApp charges are completed only by a verified webhook.');
    }

    public function verifyWebhook(
        string $rawBody,
        string $webhookId,
        string $timestamp,
        string $standardSignature,
        string $legacySignature,
    ): bool {
        return $this->client->verifyWebhook(
            $rawBody,
            $webhookId,
            $timestamp,
            $standardSignature,
            $legacySignature,
        );
    }

    /** @param array<string, mixed> $resource */
    public function captureFromWebhook(array $resource): GatewayCapture
    {
        return $this->client->captureFromWebhook($resource);
    }
}
