<?php

namespace FusionGen\Authentication\Totp;

use InvalidArgumentException;

/** RFC 6238 SHA-1 TOTP compatible with WoW emulator authentication servers. */
final class Totp
{
    public function verify(
        string $secret,
        string $code,
        ?int $timestamp = null,
        int $window = 1,
    ): bool {
        if (
            strlen($secret) < 16
            || preg_match('/^[0-9]{6}$/D', $code) !== 1
            || $window < 0
            || $window > 2
        ) {
            return false;
        }

        $counter = intdiv($timestamp ?? time(), 30);
        for ($offset = -$window; $offset <= $window; $offset++) {
            if (hash_equals($this->at($secret, $counter + $offset), $code)) {
                return true;
            }
        }

        return false;
    }

    public function at(string $secret, int $counter): string
    {
        if (strlen($secret) < 16 || $counter < 0) {
            throw new InvalidArgumentException('The TOTP input is invalid.');
        }

        $message = pack('N2', intdiv($counter, 4294967296), $counter & 0xffffffff);
        $digest = hash_hmac('sha1', $message, $secret, true);
        $offset = ord($digest[19]) & 15;
        $value = unpack('N', substr($digest, $offset, 4));
        $number = (($value[1] ?? 0) & 0x7fffffff) % 1000000;

        return str_pad((string) $number, 6, '0', STR_PAD_LEFT);
    }
}
