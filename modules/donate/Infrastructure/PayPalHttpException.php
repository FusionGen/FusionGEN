<?php

namespace Modules\Donate\Infrastructure;

use RuntimeException;

final class PayPalHttpException extends RuntimeException
{
    public function __construct(public readonly int $statusCode)
    {
        parent::__construct('PayPal rejected the request.');
    }
}
