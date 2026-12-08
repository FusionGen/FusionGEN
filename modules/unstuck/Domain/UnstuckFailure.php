<?php

declare(strict_types=1);

namespace Modules\Unstuck\Domain;

use RuntimeException;

final class UnstuckFailure extends RuntimeException
{
    public function __construct(public readonly UnstuckFailureReason $reason)
    {
        parent::__construct($reason->value);
    }
}
