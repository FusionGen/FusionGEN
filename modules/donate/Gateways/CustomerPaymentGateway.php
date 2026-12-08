<?php

namespace Modules\Donate\Gateways;

use Modules\Donate\Domain\DonationPackage;
use Modules\Donate\Domain\GatewayCheckout;

/** Optional extension for gateways that require verified account contact data. */
interface CustomerPaymentGateway extends PaymentGateway
{
    public function createCustomerCheckout(
        string $reference,
        DonationPackage $package,
        string $description,
        string $returnUrl,
        string $cancelUrl,
        string $customerEmail,
        string $locale,
    ): GatewayCheckout;
}
