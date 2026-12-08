<?php

namespace Modules\Donate\Domain;

final class DonationCheckout
{
    public function __construct(
        public string $reference,
        public string $approvalUrl,
    ) {
    }
}
