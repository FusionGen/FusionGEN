<?php

namespace FusionGen\Authentication\Totp;

use FusionGen\Emulators\EmulatorTotpDefinition;
use FusionGen\Emulators\TotpSecretStorage;
use RuntimeException;

/** Encodes exactly the format expected by the selected emulator core. */
final class EmulatorTotpSecretCodec
{
    public function __construct(
        private readonly string $masterSecret,
        private readonly Base32 $base32 = new Base32(),
    ) {
        if (
            $masterSecret !== ''
            && preg_match('/^[0-9a-fA-F]{32}$/D', $masterSecret) !== 1
        ) {
            throw new RuntimeException('TOTPMasterSecret must contain exactly 32 hexadecimal characters.');
        }
    }

    public function encode(
        string $secret,
        EmulatorTotpDefinition $definition,
    ): string {
        if (strlen($secret) !== 20) {
            throw new RuntimeException('A WoW emulator TOTP secret must contain 20 bytes.');
        }

        if ($definition->storage === TotpSecretStorage::Base32) {
            return $this->base32->encode($secret);
        }
        if ($this->masterSecret === '') {
            return $secret;
        }

        $iv = random_bytes(12);
        $tag = '';
        $ciphertext = openssl_encrypt(
            $secret,
            'aes-128-gcm',
            $this->key(),
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            '',
            12,
        );
        if (!is_string($ciphertext) || strlen($tag) !== 12) {
            throw new RuntimeException('The emulator TOTP secret could not be encrypted.');
        }

        return $ciphertext . $iv . $tag;
    }

    public function decode(
        string $stored,
        EmulatorTotpDefinition $definition,
    ): string {
        if ($definition->storage === TotpSecretStorage::Base32) {
            $decoded = $this->base32->decode($stored);
            if (strlen($decoded) !== 20) {
                throw new RuntimeException('The stored emulator TOTP secret has an invalid length.');
            }

            return $decoded;
        }
        if ($this->masterSecret === '') {
            if (strlen($stored) !== 20) {
                throw new RuntimeException('The stored emulator TOTP secret has an invalid length.');
            }

            return $stored;
        }
        if (strlen($stored) !== 44) {
            throw new RuntimeException('The encrypted emulator TOTP secret has an invalid length.');
        }

        $secret = openssl_decrypt(
            substr($stored, 0, 20),
            'aes-128-gcm',
            $this->key(),
            OPENSSL_RAW_DATA,
            substr($stored, 20, 12),
            substr($stored, 32, 12),
        );
        if (!is_string($secret) || strlen($secret) !== 20) {
            throw new RuntimeException('The emulator TOTP secret could not be decrypted.');
        }

        return $secret;
    }

    private function key(): string
    {
        $binary = hex2bin($this->masterSecret);
        if (!is_string($binary) || strlen($binary) !== 16) {
            throw new RuntimeException('TOTPMasterSecret is invalid.');
        }

        return strrev($binary);
    }
}
