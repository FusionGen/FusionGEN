<?php

namespace FusionGen\Emulators;

use RuntimeException;

/** Implements the binary SRP-6 verifier format used by AzerothCore and Trinity RBAC schemas. */
final class Srp6CredentialCodec
{
    private const GENERATOR = 7;
    private const MODULUS = '894B645E89E1535BBDAD5B8B290650530801B18EBFBF5E8FAB3C82872A3E9BB7';
    private const SIZE = 32;

    /** @return array{salt: string, verifier: string} */
    public function create(
        string $username,
        string $password,
        ?string $salt = null,
    ): array {
        if (!extension_loaded('gmp')) {
            throw new RuntimeException(
                'The GMP extension is required for SRP-6 credentials.',
            );
        }

        $salt ??= random_bytes(self::SIZE);
        if (strlen($salt) !== self::SIZE) {
            throw new RuntimeException(
                'SRP-6 salt must contain exactly 32 bytes.',
            );
        }

        $identity = strtoupper($username . ':' . $password);
        $hash = hash('sha1', $salt . hash('sha1', $identity, true), true);
        $exponent = gmp_import($hash, 1, GMP_LSW_FIRST);
        $verifier = gmp_export(
            gmp_powm(
                gmp_init(self::GENERATOR),
                $exponent,
                gmp_init(self::MODULUS, 16),
            ),
            1,
            GMP_LSW_FIRST,
        );

        return [
            'salt' => $salt,
            'verifier' => str_pad($verifier, self::SIZE, "\0", STR_PAD_RIGHT),
        ];
    }
}
