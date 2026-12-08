<?php

namespace Modules\Donate\Domain;

final class GatewayCapture
{
    public function __construct(
        public string $orderId,
        public string $transactionId,
        public int $amountMinor,
        public string $currency,
        public string $reference,
        public ?string $payerEmail,
    ) {
    }
}
