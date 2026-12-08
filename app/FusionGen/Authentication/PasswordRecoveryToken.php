<?php

namespace FusionGen\Authentication;

/** One-time password recovery data claimed from the CMS database. */
final class PasswordRecoveryToken
{
    public function __construct(
        public readonly string $username,
        public readonly string $email,
    ) {
    }
}
