<?php

namespace FusionGen\Installation;

final class DatabaseConnectionResult
{
    private function __construct(
        public readonly bool $connected,
        public readonly ?DatabaseConnectionFailure $failure,
    ) {
    }

    public static function connected(): self
    {
        return new self(true, null);
    }

    public static function failed(DatabaseConnectionFailure $failure): self
    {
        return new self(false, $failure);
    }
}
