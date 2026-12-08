<?php

namespace FusionGen\Authentication;

use FusionGen\Identity\Principal;

/** Emulator-specific implementations verify external account credentials. */
interface CredentialVerifier
{
    public function verify(string $username, string $password): ?Principal;
}
