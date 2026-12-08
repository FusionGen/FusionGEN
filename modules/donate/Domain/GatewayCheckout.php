<?php

namespace Modules\Donate\Domain;

final class GatewayCheckout
{
    public function __construct(
        public string $orderId,
        public string $approvalUrl,
    ) {
    }
}
