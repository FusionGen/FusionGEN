<?php

namespace FusionGen\Emulators;

use RuntimeException;

/** Battle.net credential formats exposed by the supported emulator configurations. */
final class BattleNetCredentialCodec
{
    private const V1_MODULUS =
        '86A7F6DEEB306CE519770FE37D556F29944132554DED0BD68205E27F3231FEF5'
        . 'A10108238A3150C59CAF7B0B6478691C13A6ACF5E1B5ADAFD4A943D4A21A14'
        . '2B800E8A55F8BFBAC700EB77A7235EE5A609E350EA9FC19F10D921C2FA832E4'
        . '461B7125D38D254A0BE873DFC27858ACB3F8B9F258461E4373BC3A6C2A96343'
        . '24AB';
    private const V2_MODULUS =
        'AC6BDB41324A9A9BF166DE5E1389582FAF72B6651987EE07FC3192943DB56050'
        . 'A37329CBB4A099ED8193E0757767A13DD52312AB4B03310DCD7F48A9DA04FD50'
        . 'E8083969EDB767B0CF6095179A163AB3661A05FBD5FAAAE82918A9962F0B93B8'
        . '55F97993EC975EEAA80D740ADBF4FF747359D041D5C33EA71D281E446B14773BC'
        . 'A97B43A23FB801676BD207A436C6481F1D2B9078717461A5B9D32E688F877485'
        . '44523B524B0D57D5EA77A2775D2ECFA032CFBDBF52FB3786160279004E57AE6A'
        . 'F874E7303CE53299CCC041C7BC308D82A5698F3A8D0C38271AE35F8E9DBFBB69'
        . '4B5C803D89F7AE435DE236D525F54759B65E372FCD68EF20FA7111F9E4AFF73';

    /** @return array{scheme: string, salt?: string, verifier?: string, sha_pass_hash?: string, srp_version?: int} */
    public function create(
        string $scheme,
        string $email,
        string $password,
        ?string $salt = null,
    ): array {
        return match ($scheme) {
            'sph' => $this->shaPassHash($email, $password),
            'srp6_v1' => $this->srpV1($email, $password, $salt),
            'srp6_v2' => $this->srpV2($email, $password, $salt),
            default => throw new RuntimeException('Battle.net credential scheme is unsupported.'),
        };
    }

    /** @return array{scheme: string, sha_pass_hash: string} */
    private function shaPassHash(string $email, string $password): array
    {
        $identity = strtoupper(hash('sha256', strtoupper($email)))
            . ':' . strtoupper($password);
        $binary = hex2bin(hash('sha256', $identity));
        if ($binary === false) {
            throw new RuntimeException('Battle.net SHA-256 encoding failed.');
        }

        return [
            'scheme' => 'sph',
            'sha_pass_hash' => strtoupper(bin2hex(strrev($binary))),
        ];
    }

    /** @return array{scheme: string, salt: string, verifier: string, srp_version: int} */
    private function srpV1(string $email, string $password, ?string $salt): array
    {
        $this->requireGmp();
        $salt ??= random_bytes(32);
        if (strlen($salt) !== 32) {
            throw new RuntimeException('Battle.net SRP-6 v1 salt must contain 32 bytes.');
        }
        $identity = strtoupper(
            hash('sha256', strtoupper($email))
            . ':'
            . substr($password, 0, 16),
        );
        $hash = hash('sha256', $salt . hash('sha256', $identity, true), true);
        $exponent = gmp_import($hash, 1, GMP_LSW_FIRST);
        if ($exponent === false) {
            throw new RuntimeException('Battle.net SRP-6 v1 exponent import failed.');
        }
        $verifier = gmp_export(
            gmp_powm(gmp_init(2), $exponent, gmp_init(self::V1_MODULUS, 16)),
            1,
            GMP_LSW_FIRST,
        );

        return [
            'scheme' => 'srp6_v1',
            'salt' => $salt,
            'verifier' => str_pad($verifier, 128, "\0", STR_PAD_RIGHT),
            'srp_version' => 1,
        ];
    }

    /** @return array{scheme: string, salt: string, verifier: string, srp_version: int} */
    private function srpV2(string $email, string $password, ?string $salt): array
    {
        $this->requireGmp();
        $salt ??= random_bytes(32);
        if (strlen($salt) !== 32) {
            throw new RuntimeException('Battle.net SRP-6 v2 salt must contain 32 bytes.');
        }
        $identity = strtoupper(hash('sha256', strtoupper($email)))
            . ':' . $password;
        $bytes = hash_pbkdf2('sha512', $identity, $salt, 15000, 64, true);
        $exponent = gmp_import($bytes, 1, GMP_MSW_FIRST);
        if ($exponent === false) {
            throw new RuntimeException('Battle.net SRP-6 v2 exponent import failed.');
        }
        if ((ord($bytes[0]) & 0x80) !== 0) {
            $exponent = gmp_sub($exponent, gmp_pow(2, 512));
        }
        $modulus = gmp_init(self::V2_MODULUS, 16);
        $exponent = gmp_mod($exponent, gmp_sub($modulus, 1));
        $verifier = gmp_export(
            gmp_powm(gmp_init(2), $exponent, $modulus),
            1,
            GMP_LSW_FIRST,
        );

        return [
            'scheme' => 'srp6_v2',
            'salt' => $salt,
            'verifier' => str_pad($verifier, 256, "\0", STR_PAD_RIGHT),
            'srp_version' => 2,
        ];
    }

    private function requireGmp(): void
    {
        if (!extension_loaded('gmp')) {
            throw new RuntimeException('The GMP extension is required for Battle.net credentials.');
        }
    }
}
