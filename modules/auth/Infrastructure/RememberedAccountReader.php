<?php

declare(strict_types=1);

namespace Modules\Auth\Infrastructure;

use FusionGen\Identity\Principal;

interface RememberedAccountReader
{
    public function principal(int $accountId): ?Principal;
}
