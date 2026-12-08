<?php

declare(strict_types=1);

namespace FusionGen\Updates;

use OpenSSLAsymmetricKey;
use RuntimeException;

/** Verifies a detached base64 RSA-SHA256 signature using the embedded trust root. */
final class ReleaseSignatureVerifier
{
    private const MAX_KEY_BYTES = 16_384;
    private const MAX_SIGNATURE_BYTES = 8_192;

    public function __construct(private readonly string $publicKeyPath)
    {
    }

    public function isConfigured(): bool
    {
        try {
            $this->key();

            return true;
        } catch (RuntimeException) {
            return false;
        }
    }

    public function verify(string $manifest, string $encodedSignature): void
    {
        $key = $this->key();
        $encodedSignature = trim($encodedSignature);
        if (
            $encodedSignature === ''
            || strlen($encodedSignature) > self::MAX_SIGNATURE_BYTES
            || preg_match('/^[A-Za-z0-9+\/]+={0,2}$/D', $encodedSignature) !== 1
        ) {
            throw new RuntimeException('The release signature is invalid.');
        }
        $signature = base64_decode($encodedSignature, true);
        if (!is_string($signature) || $signature === '') {
            throw new RuntimeException('The release signature is invalid.');
        }
        $result = openssl_verify($manifest, $signature, $key, OPENSSL_ALGO_SHA256);
        if ($result !== 1) {
            throw new RuntimeException('The release signature could not be verified.');
        }
    }

    private function key(): OpenSSLAsymmetricKey
    {
        if (
            !is_file($this->publicKeyPath)
            || is_link($this->publicKeyPath)
            || !is_readable($this->publicKeyPath)
        ) {
            throw new RuntimeException('The FusionGEN update signing key is unavailable.');
        }
        $size = filesize($this->publicKeyPath);
        if (!is_int($size) || $size < 1 || $size > self::MAX_KEY_BYTES) {
            throw new RuntimeException('The FusionGEN update signing key is invalid.');
        }
        $pem = file_get_contents($this->publicKeyPath);
        $key = is_string($pem) ? @openssl_pkey_get_public($pem) : false;
        if (!$key instanceof OpenSSLAsymmetricKey) {
            throw new RuntimeException('The FusionGEN update signing key is invalid.');
        }
        $details = openssl_pkey_get_details($key);
        if (
            !is_array($details)
            || ($details['type'] ?? null) !== OPENSSL_KEYTYPE_RSA
            || !is_int($details['bits'] ?? null)
            || $details['bits'] < 3072
        ) {
            throw new RuntimeException('The FusionGEN update signing key must be RSA-3072 or stronger.');
        }

        return $key;
    }
}
