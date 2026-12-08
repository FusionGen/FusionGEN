<?php

namespace FusionGen\Realms;

use CodeIgniter\Encryption\EncrypterInterface;
use RuntimeException;
use Throwable;

/** Encrypts write-only realm credentials and binds ciphertext to one realm field. */
final class RealmCredentialCipher
{
    private const PREFIX = 'fgenc:v1:';

    public function __construct(private readonly EncrypterInterface $encrypter)
    {
    }

    public function encrypt(string $value, int $realmId, string $field): string
    {
        if ($value === '') {
            return '';
        }
        $context = $this->context($realmId, $field);

        try {
            $payload = json_encode(
                ['context' => $context, 'value' => $value],
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES,
            );

            return self::PREFIX . base64_encode($this->encrypter->encrypt($payload));
        } catch (Throwable $exception) {
            throw new RuntimeException('Realm credential encryption failed.', 0, $exception);
        }
    }

    public function decrypt(?string $value, int $realmId, string $field): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        if (!$this->isEncrypted($value)) {
            throw new RuntimeException('An unencrypted realm credential was rejected. Run the realm credential migration.');
        }

        $encoded = substr($value, strlen(self::PREFIX));
        $ciphertext = base64_decode($encoded, true);
        if (!is_string($ciphertext)) {
            throw new RuntimeException('A realm credential has an invalid encoding.');
        }

        try {
            $payload = json_decode($this->encrypter->decrypt($ciphertext), true, 8, JSON_THROW_ON_ERROR);
        } catch (Throwable $exception) {
            throw new RuntimeException('Realm credential decryption failed.', 0, $exception);
        }
        if (
            !is_array($payload)
            || !hash_equals($this->context($realmId, $field), (string) ($payload['context'] ?? ''))
            || !is_string($payload['value'] ?? null)
        ) {
            throw new RuntimeException('A realm credential was moved or tampered with.');
        }

        return $payload['value'];
    }

    public function isEncrypted(string $value): bool
    {
        return str_starts_with($value, self::PREFIX);
    }

    private function context(int $realmId, string $field): string
    {
        if ($realmId <= 0 || !in_array($field, [
            'password',
            'console_password',
            'override_password_char',
            'override_password_world',
        ], true)) {
            throw new RuntimeException('Realm credential context is invalid.');
        }

        return 'realm:' . $realmId . ':' . $field;
    }
}
