<?php

namespace Modules\Donate\Domain;

use InvalidArgumentException;

final class DonationPackage
{
    public function __construct(
        public int $id,
        public int $amountMinor,
        public int $points,
    ) {
        if ($id <= 0 || $amountMinor <= 0 || $points <= 0) {
            throw new InvalidArgumentException('Donation package values must be positive.');
        }
    }

    public function decimalAmount(): string
    {
        return sprintf('%d.%02d', intdiv($this->amountMinor, 100), $this->amountMinor % 100);
    }
}
