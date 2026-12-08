<?php

namespace FusionGen\Authentication;

use FusionGen\Identity\Principal;

/** Fails closed until an explicitly configured emulator adapter is available. */
final class UnavailableCredentialVerifier implements CredentialVerifier
{
    public function verify(string $username, string $password): ?Principal
    {
        return null;
    }
}
