<?php

namespace FusionGen\Authentication;

/** Minimal account data that may be used by password recovery. */
final class RecoveryAccount
{
    public function __construct(
        public readonly int $id,
        public readonly string $username,
        public readonly string $email,
    ) {
    }
}
