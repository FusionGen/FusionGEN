<?php

namespace FusionGen\Authentication;

final class LoginAttempt
{
    public function __construct(
        public readonly int $attempts,
        public readonly ?int $blockedUntil,
    ) {
    }
}
