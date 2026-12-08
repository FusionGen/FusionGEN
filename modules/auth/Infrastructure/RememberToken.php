<?php

declare(strict_types=1);

namespace Modules\Auth\Infrastructure;

final readonly class RememberToken
{
    public function __construct(
        public string $selectorHash,
        public string $validatorHash,
        public int $realmId,
        public int $accountId,
        public int $securityVersion,
        public int $expiresAt,
    ) {
    }
}
