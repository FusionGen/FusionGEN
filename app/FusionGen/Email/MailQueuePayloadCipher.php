<?php

declare(strict_types=1);

namespace FusionGen\Email;

use CodeIgniter\Encryption\EncrypterInterface;
use RuntimeException;
use Throwable;

/** Encrypts queued mail data and binds it to the declared job type. */
final class MailQueuePayloadCipher
{
    private const PREFIX = 'fgmail:v1:';

    public function __construct(private readonly EncrypterInterface $encrypter)
    {
    }

    /** @param array<string, mixed> $payload */
    public function encrypt(string $type, array $payload): string
    {
        $this->assertType($type);

        try {
            $plainText = json_encode(
                [
                    'context' => $this->context($type),
                    'payload' => $payload,
                ],
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
            );

            return self::PREFIX . base64_encode($this->encrypter->encrypt($plainText));
        } catch (Throwable $exception) {
            throw new RuntimeException('Mail queue payload encryption failed.', 0, $exception);
        }
    }

    /** @return array<string, mixed> */
    public function decrypt(string $type, string $value): array
    {
        $this->assertType($type);
        if (!str_starts_with($value, self::PREFIX)) {
            throw new RuntimeException('An unencrypted mail queue payload was rejected.');
        }

        $cipherText = base64_decode(substr($value, strlen(self::PREFIX)), true);
        if (!is_string($cipherText)) {
            throw new RuntimeException('A mail queue payload has an invalid encoding.');
        }

        try {
            $decoded = json_decode(
                $this->encrypter->decrypt($cipherText),
                true,
                32,
                JSON_THROW_ON_ERROR,
            );
        } catch (Throwable $exception) {
            throw new RuntimeException('Mail queue payload decryption failed.', 0, $exception);
        }
        if (
            !is_array($decoded)
            || !is_array($decoded['payload'] ?? null)
            || !is_string($decoded['context'] ?? null)
            || !hash_equals($this->context($type), $decoded['context'])
        ) {
            throw new RuntimeException('A mail queue payload was moved or tampered with.');
        }

        return $decoded['payload'];
    }

    private function assertType(string $type): void
    {
        if (preg_match('/^[a-z][a-z0-9_.-]{0,63}$/D', $type) !== 1) {
            throw new RuntimeException('Mail queue job type is invalid.');
        }
    }

    private function context(string $type): string
    {
        return 'mail-queue:' . $type;
    }
}
