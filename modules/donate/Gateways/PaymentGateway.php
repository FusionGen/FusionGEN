<?php

namespace Modules\Donate\Gateways;

use Modules\Donate\Domain\DonationPackage;
use Modules\Donate\Domain\GatewayCapture;
use Modules\Donate\Domain\GatewayCheckout;

interface PaymentGateway
{
    public function slug(): string;

    public function isEnabled(): bool;

    public function currency(): string;

    public function createCheckout(
        string $reference,
        DonationPackage $package,
        string $description,
        string $returnUrl,
        string $cancelUrl,
    ): GatewayCheckout;

    public function capture(string $orderId, string $requestId): GatewayCapture;
}
