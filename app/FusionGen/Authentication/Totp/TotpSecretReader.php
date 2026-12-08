<?php

namespace FusionGen\Authentication\Totp;

interface TotpSecretReader
{
    /** Returns the raw 20-byte secret, null when disabled, or throws on failure. */
    public function secret(int $accountId): ?string;
}
