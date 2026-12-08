<?php

namespace FusionGen\Emulators;

use RuntimeException;
use Throwable;

/** Implements the hexadecimal SRP-6 credential format used by CMaNGOS and VMaNGOS. */
final class MangosSrp6HexCredentialCodec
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
                'The GMP extension is required for MaNGOS SRP-6 credentials.',
            );
        }

        if ($username === '') {
            throw new RuntimeException('The account username must not be empty.');
        }

        $salt = $salt === null
            ? $this->createSalt()
            : $this->normalizeHex($salt, 'salt');
        $identityHash = hash(
            'sha1',
            strtoupper($username) . ':' . strtoupper($password),
            true,
        );
        $exponentHash = hash(
            'sha1',
            $this->hexToLittleEndianBytes($salt) . $identityHash,
            true,
        );
        $exponent = gmp_import($exponentHash, 1, GMP_LSW_FIRST);
        if ($exponent === false) {
            throw new RuntimeException('The MaNGOS SRP-6 exponent is invalid.');
        }

        $verifier = gmp_powm(
            gmp_init(self::GENERATOR),
            $exponent,
            gmp_init(self::MODULUS, 16),
        );

        return [
            'salt' => $salt,
            'verifier' => $this->normalizeHex(
                gmp_strval($verifier, 16),
                'verifier',
            ),
        ];
    }

    public function matches(
        string $username,
        string $password,
        string $salt,
        string $verifier,
    ): bool {
        try {
            $expected = $this->create($username, $password, $salt)['verifier'];
            $stored = $this->normalizeHex($verifier, 'verifier');

            return hash_equals($stored, $expected);
        } catch (Throwable) {
            return false;
        }
    }

    private function createSalt(): string
    {
        $bytes = random_bytes(self::SIZE);

        // OpenSSL BN_rand(256, 0, 1) sets the highest bit and produces an odd value.
        $bytes[0] = chr(ord($bytes[0]) | 0x80);
        $bytes[self::SIZE - 1] = chr(ord($bytes[self::SIZE - 1]) | 0x01);

        return strtoupper(bin2hex($bytes));
    }

    private function normalizeHex(string $value, string $field): string
    {
        if (
            $value === ''
            || strlen($value) > self::SIZE * 2
            || preg_match('/\A[0-9A-Fa-f]+\z/D', $value) !== 1
        ) {
            throw new RuntimeException(
                sprintf('The MaNGOS SRP-6 %s is not valid hexadecimal.', $field),
            );
        }

        $normalized = strtoupper(ltrim($value, '0'));
        if ($normalized === '') {
            throw new RuntimeException(
                sprintf('The MaNGOS SRP-6 %s must not be zero.', $field),
            );
        }

        return strlen($normalized) % 2 === 0
            ? $normalized
            : '0' . $normalized;
    }

    private function hexToLittleEndianBytes(string $value): string
    {
        $padded = strlen($value) % 2 === 0 ? $value : '0' . $value;
        $bytes = hex2bin($padded);
        if ($bytes === false) {
            throw new RuntimeException('The MaNGOS SRP-6 salt is invalid.');
        }

        return strrev($bytes);
    }
}
