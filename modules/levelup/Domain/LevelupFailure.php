<?php

declare(strict_types=1);

namespace Modules\Levelup\Domain;

use RuntimeException;

final class LevelupFailure extends RuntimeException
{
    public function __construct(public readonly LevelupFailureReason $reason)
    {
        parent::__construct($reason->value);
    }
}
