<?php

declare(strict_types=1);

namespace FusionGen\Administration;

final class AdminPinRecord
{
    public function __construct(
        public readonly ?string $hash,
        public readonly int $version,
    ) {
    }

    public function isConfigured(): bool
    {
        return is_string($this->hash) && $this->hash !== '';
    }
}
