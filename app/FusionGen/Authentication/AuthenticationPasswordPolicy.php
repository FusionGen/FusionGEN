<?php

namespace FusionGen\Authentication;

use FusionGen\Emulators\EmulatorRegistry;
use FusionGen\Realms\RealmRegistry;
use InvalidArgumentException;

/** Resolves the password boundary owned by the configured authentication core. */
final class AuthenticationPasswordPolicy
{
    public const SAFE_MAXIMUM_LENGTH = 16;

    private ?int $maximumLength = null;

    public function __construct(
        private readonly RealmRegistry $realms,
        private readonly int $realmId,
    ) {
    }

    public function maximumLength(): int
    {
        if ($this->maximumLength !== null) {
            return $this->maximumLength;
        }

        $realm = $this->realms->authenticationRealm($this->realmId);
        if ($realm === null) {
            return $this->maximumLength = self::SAFE_MAXIMUM_LENGTH;
        }

        try {
            return $this->maximumLength = EmulatorRegistry::for($realm->emulator)
                ->accountCredentials
                ?->maximumPasswordLength
                ?? self::SAFE_MAXIMUM_LENGTH;
        } catch (InvalidArgumentException) {
            return $this->maximumLength = self::SAFE_MAXIMUM_LENGTH;
        }
    }
}
