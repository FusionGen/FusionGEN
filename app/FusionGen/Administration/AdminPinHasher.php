<?php

declare(strict_types=1);

namespace FusionGen\Administration;

use RuntimeException;

/** Hashes the low-entropy PIN together with the installation secret. */
final class AdminPinHasher
{
    public function __construct(private readonly string $secret)
    {
        if (strlen($secret) < 32) {
            throw new RuntimeException('The ACP PIN pepper is unavailable.');
        }
    }

    public function hash(string $pin): string
    {
        $hash = password_hash($this->peppered($pin), $this->algorithm());
        if (!is_string($hash)) {
            throw new RuntimeException('The ACP PIN could not be hashed.');
        }

        return $hash;
    }

    public function verify(string $pin, string $hash): bool
    {
        return password_verify($this->peppered($pin), $hash);
    }

    public function needsRehash(string $hash): bool
    {
        return password_needs_rehash($hash, $this->algorithm());
    }

    private function peppered(string $pin): string
    {
        return hash_hmac('sha256', $pin, $this->secret);
    }

    private function algorithm(): string|int
    {
        return defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
    }
}
