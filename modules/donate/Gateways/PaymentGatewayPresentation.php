<?php

namespace Modules\Donate\Gateways;

/** Optional display metadata; gateways without it receive safe convention defaults. */
interface PaymentGatewayPresentation
{
    public function displayName(): string;

    public function currencySign(): string;
}
