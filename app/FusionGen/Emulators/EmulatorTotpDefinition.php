<?php

namespace FusionGen\Emulators;

use InvalidArgumentException;

/** TOTP account field and storage format owned by one concrete emulator. */
final class EmulatorTotpDefinition
{
    private function __construct(
        public readonly string $column,
        public readonly TotpSecretStorage $storage,
    ) {
        if (preg_match('/^[A-Za-z][A-Za-z0-9_]{0,63}$/', $column) !== 1) {
            throw new InvalidArgumentException('The emulator TOTP column is invalid.');
        }
    }

    public static function tokenKey(string $column = 'token_key'): self
    {
        return new self($column, TotpSecretStorage::Base32);
    }

    public static function binary(
        string $column = 'totp_secret',
    ): self {
        return new self($column, TotpSecretStorage::Binary);
    }
}
