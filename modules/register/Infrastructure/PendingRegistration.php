<?php

namespace Modules\Register\Infrastructure;

final class PendingRegistration
{
    public function __construct(
        public readonly string $tokenHash,
        public readonly string $username,
        public readonly string $email,
        public readonly string $password,
        public readonly ?int $referrerId = null,
    ) {
    }
}
