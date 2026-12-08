<?php

declare(strict_types=1);

use Modules\Donate\Domain\DonationPackage;
use Modules\Donate\Domain\GatewayCapture;
use Modules\Donate\Domain\GatewayCheckout;
use Modules\Donate\Gateways\GatewayRegistry;
use Modules\Donate\Gateways\PaymentGateway;
use Modules\Donate\Gateways\PaymentGatewayPresentation;

require_once __DIR__ . '/../modules/donate/Domain/DonationPackage.php';
require_once __DIR__ . '/../modules/donate/Domain/GatewayCapture.php';
require_once __DIR__ . '/../modules/donate/Domain/GatewayCheckout.php';
require_once __DIR__ . '/../modules/donate/Gateways/PaymentGateway.php';
require_once __DIR__ . '/../modules/donate/Gateways/PaymentGatewayPresentation.php';
require_once __DIR__ . '/../modules/donate/Gateways/GatewayRegistry.php';

$gateway = new class () implements PaymentGateway, PaymentGatewayPresentation {
    public function slug(): string
    {
        return 'example';
    }

    public function isEnabled(): bool
    {
        return true;
    }

    public function currency(): string
    {
        return 'EUR';
    }

    public function displayName(): string
    {
        return 'Example Pay';
    }

    public function currencySign(): string
    {
        return '€';
    }

    public function createCheckout(
        string $reference,
        DonationPackage $package,
        string $description,
        string $returnUrl,
        string $cancelUrl,
    ): GatewayCheckout {
        return new GatewayCheckout('order', 'https://gateway.example/checkout');
    }

    public function capture(string $orderId, string $requestId): GatewayCapture
    {
        return new GatewayCapture($orderId, 'transaction', 100, 'EUR', '', null);
    }
};

$registry = new GatewayRegistry([$gateway]);
if ($registry->enabled('example') !== $gateway || $registry->enabledSlugs() !== ['example']) {
    throw new RuntimeException('Enabled payment gateways must be resolved by their validated slug.');
}
$options = $registry->enabledOptions();
if (
    count($options) !== 1
    || $options[0]['name'] !== 'Example Pay'
    || $options[0]['currencySign'] !== '€'
) {
    throw new RuntimeException('Gateway presentation metadata was not exposed to the Donate page.');
}

try {
    new GatewayRegistry([$gateway, $gateway]);
    throw new RuntimeException('Duplicate gateway slugs must be rejected.');
} catch (RuntimeException $exception) {
    if (!str_contains($exception->getMessage(), 'registered more than once')) {
        throw $exception;
    }
}

echo "Donate gateway registry contract passed.\n";
