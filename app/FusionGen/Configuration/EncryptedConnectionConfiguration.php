<?php

declare(strict_types=1);

namespace FusionGen\Configuration;

use RuntimeException;

/** Bootstrap-safe authenticated configuration encryption; never depends on CI4's DB/encrypter services. */
final class EncryptedConnectionConfiguration
{
    private const FORMAT = 'fusiongen-connections:v1';
    private const AAD = 'FusionGEN private database configuration v1';

    public static function keyPath(string $path): string
    {
        return dirname($path) . DIRECTORY_SEPARATOR . 'connections.key.php';
    }

    public static function read(string $path): array
    {
        if (is_link($path) || !is_file($path) || !is_readable($path)) {
            throw new RuntimeException('Private connection configuration is unavailable.');
        }
        $data = (static fn (string $file): mixed => require $file)($path);
        if (!is_array($data)) {
            throw new RuntimeException('Private connection configuration must return an array.');
        }
        if (!array_key_exists('format', $data) && !array_key_exists('ciphertext', $data)) {
            // Read-only compatibility until the explicit installer/ACP/migration conversion.
            return $data;
        }
        if (($data['format'] ?? null) !== self::FORMAT || !is_string($data['ciphertext'] ?? null)) {
            throw new RuntimeException('Encrypted connection configuration has an invalid format.');
        }
        $payload = base64_decode($data['ciphertext'], true);
        if (!is_string($payload) || strlen($payload) < 29) {
            throw new RuntimeException('Encrypted connection configuration is invalid.');
        }
        $plain = openssl_decrypt(substr($payload, 28), 'aes-256-gcm', self::readKey($path),
            OPENSSL_RAW_DATA, substr($payload, 0, 12), substr($payload, 12, 16), self::AAD);
        if (!is_string($plain)) {
            throw new RuntimeException('Private connection configuration cannot be decrypted. Restore its matching key file.');
        }
        $configuration = json_decode($plain, true, 64, JSON_THROW_ON_ERROR);
        if (!is_array($configuration)) {
            throw new RuntimeException('Decrypted connection configuration is invalid.');
        }

        return $configuration;
    }

    public static function isProtected(string $path): bool
    {
        if (!is_file($path) || is_link($path)) {
            return false;
        }
        try {
            $data = (static fn (string $file): mixed => require $file)($path);
        } catch (\ParseError) {
            return false;
        }

        return is_array($data) && (array_key_exists('format', $data) || array_key_exists('ciphertext', $data));
    }

    /** Returns only the opaque envelope, never the cleartext settings or key. */
    public static function encode(string $path, array $configuration): array
    {
        if (self::isProtected($path)) {
            // Lost/corrupt keys must never be replaced implicitly, even on an installer retry.
            self::read($path);
        }
        self::ensureKey($path);
        $nonce = random_bytes(12);
        $tag = '';
        $ciphertext = openssl_encrypt(json_encode($configuration, JSON_THROW_ON_ERROR), 'aes-256-gcm',
            self::readKey($path), OPENSSL_RAW_DATA, $nonce, $tag, self::AAD, 16);
        if (!is_string($ciphertext) || strlen($tag) !== 16) {
            throw new RuntimeException('Private connection configuration encryption failed.');
        }

        return ['format' => self::FORMAT, 'ciphertext' => base64_encode($nonce . $tag . $ciphertext)];
    }

    private static function readKey(string $path): string
    {
        $keyPath = self::keyPath($path);
        if (is_link($keyPath) || !is_file($keyPath) || !is_readable($keyPath)) {
            throw new RuntimeException('The private connection key is missing or unreadable. Restore it from backup.');
        }
        $key = (static fn (string $file): mixed => require $file)($keyPath);
        $decoded = is_string($key) && str_starts_with($key, 'base64:')
            ? base64_decode(substr($key, 7), true) : false;
        if (!is_string($decoded) || strlen($decoded) !== 32) {
            throw new RuntimeException('The private connection key is invalid.');
        }

        return $decoded;
    }

    private static function ensureKey(string $path): void
    {
        $keyPath = self::keyPath($path);
        $lockPath = $keyPath . '.lock';
        if (is_link($keyPath) || is_link($lockPath)) {
            throw new RuntimeException('Private connection key paths must not be symbolic links.');
        }
        $lock = fopen($lockPath, 'c');
        if ($lock === false) {
            throw new RuntimeException('The private connection key lock is unavailable.');
        }
        @chmod($lockPath, 0600);
        try {
            if (!flock($lock, LOCK_EX)) {
                throw new RuntimeException('The private connection key cannot be locked.');
            }
            if (is_file($keyPath)) {
                self::readKey($path);
                return;
            }
            $temporary = tempnam(dirname($path), 'fusiongen-key-');
            if ($temporary === false) {
                throw new RuntimeException('The private connection key cannot be prepared.');
            }
            try {
                @chmod($temporary, 0600);
                $contents = '<?php' . PHP_EOL . 'return ' . var_export('base64:' . base64_encode(random_bytes(32)), true) . ';' . PHP_EOL;
                if (file_put_contents($temporary, $contents, LOCK_EX) === false || !rename($temporary, $keyPath)) {
                    throw new RuntimeException('The private connection key cannot be saved.');
                }
                @chmod($keyPath, 0600);
            } finally {
                if (is_file($temporary)) {
                    unlink($temporary);
                }
            }
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }
}
