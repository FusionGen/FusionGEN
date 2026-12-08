<?php

namespace FusionGen\Emulators;

use InvalidArgumentException;

/**
 * Credential fields supplied by one concrete emulator definition.
 *
 * No registry or shared database mapping lives in this value object.
 */
final class EmulatorAccountDefinition
{
    /** @param non-empty-string $passwordColumn */
    private function __construct(
        public readonly string $slug,
        public readonly AccountPasswordScheme $scheme,
        public readonly string $passwordColumn,
        public readonly ?string $saltColumn = null,
        public readonly int $maximumPasswordLength = 16,
    ) {
        if ($maximumPasswordLength < 1 || $maximumPasswordLength > 128) {
            throw new InvalidArgumentException(
                'Emulator password limits must be between 1 and 128 characters.',
            );
        }
    }

    public static function shaPassHash(
        string $slug,
        string $passwordColumn = 'sha_pass_hash',
        int $maximumPasswordLength = 16,
    ): self {
        return new self(
            $slug,
            AccountPasswordScheme::ShaPassHash,
            $passwordColumn,
            maximumPasswordLength: $maximumPasswordLength,
        );
    }

    public static function srp6(
        string $slug,
        string $verifierColumn = 'verifier',
        string $saltColumn = 'salt',
        int $maximumPasswordLength = 16,
    ): self {
        return new self(
            $slug,
            AccountPasswordScheme::Srp6,
            $verifierColumn,
            $saltColumn,
            $maximumPasswordLength,
        );
    }

    public static function mangosSrp6Hex(
        string $slug,
        string $verifierColumn = 'v',
        string $saltColumn = 's',
        int $maximumPasswordLength = 16,
    ): self {
        return new self(
            $slug,
            AccountPasswordScheme::MangosSrp6Hex,
            $verifierColumn,
            $saltColumn,
            $maximumPasswordLength,
        );
    }
}
