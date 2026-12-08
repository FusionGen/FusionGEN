<?php

namespace Modules\Store\Services;

use RuntimeException;

final class StoreDeliveryException extends RuntimeException
{
    /** @param list<array<string, mixed>> $deliveryLog */
    public function __construct(
        string $message,
        public readonly array $deliveryLog,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }
}
