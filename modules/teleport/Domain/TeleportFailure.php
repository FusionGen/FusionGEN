<?php

namespace Modules\Teleport\Domain;

use RuntimeException;

final class TeleportFailure extends RuntimeException
{
    public function __construct(public readonly TeleportFailureReason $reason)
    {
        parent::__construct($reason->value);
    }
}
