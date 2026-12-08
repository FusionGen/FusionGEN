<?php

namespace FusionGen\Authentication\Totp;

use FusionGen\Identity\IdentitySession;

/** Short-lived server-side enrollment secret; nothing is persisted before verification. */
final class TotpEnrollmentSession
{
    private const SESSION_KEY = 'fusiongen.auth.totp_enrollment';

    public function __construct(
        private readonly IdentitySession $session,
        private readonly string $issuer,
        private readonly int $lifetime = 600,
        private readonly Base32 $base32 = new Base32(),
    ) {
    }

    public function begin(int $accountId): string
    {
        $existing = $this->secret($accountId);
        if ($existing !== null) {
            return $existing;
        }

        $secret = random_bytes(20);
        $this->session->set(self::SESSION_KEY, [
            'accountId' => $accountId,
            'secret' => base64_encode($secret),
            'expiresAt' => time() + $this->lifetime,
        ]);

        return $secret;
    }

    public function secret(int $accountId): ?string
    {
        $payload = $this->session->get(self::SESSION_KEY);
        if (
            !is_array($payload)
            || ($payload['accountId'] ?? null) !== $accountId
            || !is_string($payload['secret'] ?? null)
            || !is_int($payload['expiresAt'] ?? null)
            || $payload['expiresAt'] < time()
        ) {
            $this->clear();

            return null;
        }

        $secret = base64_decode($payload['secret'], true);
        if (!is_string($secret) || strlen($secret) !== 20) {
            $this->clear();

            return null;
        }

        return $secret;
    }

    public function manualKey(string $secret): string
    {
        return $this->base32->encode($secret);
    }

    public function uri(string $username, string $secret): string
    {
        $issuer = trim($this->issuer) === '' ? 'FusionGEN' : trim($this->issuer);
        $label = rawurlencode($issuer . ':' . $username);

        return 'otpauth://totp/' . $label
            . '?secret=' . rawurlencode($this->manualKey($secret))
            . '&issuer=' . rawurlencode($issuer)
            . '&algorithm=SHA1&digits=6&period=30';
    }

    public function clear(): void
    {
        $this->session->remove(self::SESSION_KEY);
    }
}
