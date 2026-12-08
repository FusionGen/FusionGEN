<?php

namespace FusionGen\Authentication\Totp;

use InvalidArgumentException;

final class Base32
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public function encode(string $binary): string
    {
        if ($binary === '') {
            throw new InvalidArgumentException('The TOTP secret is empty.');
        }

        $buffer = 0;
        $bits = 0;
        $encoded = '';
        foreach (unpack('C*', $binary) ?: [] as $byte) {
            $buffer = ($buffer << 8) | $byte;
            $bits += 8;
            while ($bits >= 5) {
                $bits -= 5;
                $encoded .= self::ALPHABET[($buffer >> $bits) & 31];
            }
            $buffer &= (1 << $bits) - 1;
        }
        if ($bits > 0) {
            $encoded .= self::ALPHABET[($buffer << (5 - $bits)) & 31];
        }

        return $encoded;
    }

    public function decode(string $encoded): string
    {
        $encoded = strtoupper(str_replace([' ', '-'], '', trim($encoded)));
        if ($encoded === '' || preg_match('/^[A-Z2-7]+$/', $encoded) !== 1) {
            throw new InvalidArgumentException('The Base32 TOTP secret is invalid.');
        }

        $buffer = 0;
        $bits = 0;
        $binary = '';
        foreach (str_split($encoded) as $character) {
            $value = strpos(self::ALPHABET, $character);
            if ($value === false) {
                throw new InvalidArgumentException('The Base32 TOTP secret is invalid.');
            }
            $buffer = ($buffer << 5) | $value;
            $bits += 5;
            if ($bits >= 8) {
                $bits -= 8;
                $binary .= chr(($buffer >> $bits) & 255);
                $buffer &= (1 << $bits) - 1;
            }
        }

        return $binary;
    }
}
