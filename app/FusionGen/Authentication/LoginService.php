<?php

namespace FusionGen\Authentication;

use FusionGen\Authentication\Totp\Totp;
use FusionGen\Authentication\Totp\TotpRecoveryCodes;
use FusionGen\Authentication\Totp\TotpSecretReader;
use FusionGen\Identity\IdentityService;
use FusionGen\Identity\IdentitySession;
use FusionGen\Identity\Principal;

final class LoginService
{
    private const SESSION_KEY = 'fusiongen.auth.totp_pending';

    private bool $recoveryCodeUsed = false;

    public function __construct(
        private readonly CredentialVerifier $credentials,
        private readonly IdentityService $identity,
        private readonly TotpSecretReader $totpSecrets,
        private readonly IdentitySession $session,
        private readonly Totp $totp = new Totp(),
        private readonly ?TotpRecoveryCodes $recoveryCodes = null,
        private readonly int $challengeLifetime = 300,
    ) {
    }

    public function attempt(string $username, string $password): bool
    {
        return $this->begin($username, $password, false) === LoginFlowResult::SignedIn;
    }

    public function begin(
        string $username,
        string $password,
        bool $remember = false,
    ): LoginFlowResult
    {
        $this->recoveryCodeUsed = false;
        $this->cancel();
        $principal = $this->credentials->verify($username, $password);
        if ($principal === null) {
            return LoginFlowResult::InvalidCredentials;
        }

        $secret = $this->totpSecrets->secret($principal->accountId);
        if ($secret !== null) {
            $this->startTotp($principal, $remember);

            return LoginFlowResult::TotpRequired;
        }

        $this->identity->signIn($principal);

        return LoginFlowResult::SignedIn;
    }

    public function completeTotp(string $code): bool
    {
        $this->recoveryCodeUsed = false;
        $principal = $this->pendingPrincipal();
        if ($principal === null) {
            return false;
        }

        $secret = $this->totpSecrets->secret($principal->accountId);
        if ($secret === null) {
            return false;
        }

        $totpValid = $this->totp->verify($secret, $code);
        $recoveryValid = !$totpValid
            && $this->recoveryCodes?->consume($principal->accountId, $code) === true;
        if (!$totpValid && !$recoveryValid) {
            return false;
        }
        $this->recoveryCodeUsed = $recoveryValid;

        $binding = $this->pendingSecurityBinding();
        $this->cancel();
        if ($binding !== null) {
            return $this->identity->resume(
                $principal,
                $binding['realmId'],
                $binding['securityVersion'],
            );
        }
        $this->identity->signIn($principal);

        return true;
    }

    public function recoveryCodeWasUsed(): bool
    {
        return $this->recoveryCodeUsed;
    }

    public function beginRememberedTotp(
        Principal $principal,
        int $realmId,
        int $securityVersion,
    ): bool {
        if ($this->totpSecrets->secret($principal->accountId) === null) {
            return false;
        }

        $this->startTotp($principal, true, $realmId, $securityVersion);

        return true;
    }

    public function hasPendingTotp(): bool
    {
        return $this->pendingPrincipal() !== null;
    }

    public function pendingTotpPrincipal(): ?Principal
    {
        return $this->pendingPrincipal();
    }

    public function rememberRequested(): bool
    {
        $payload = $this->session->get(self::SESSION_KEY);

        return is_array($payload) && ($payload['remember'] ?? false) === true;
    }

    public function cancel(): void
    {
        $this->session->remove(self::SESSION_KEY);
    }

    private function pendingPrincipal(): ?Principal
    {
        $payload = $this->session->get(self::SESSION_KEY);
        $principal = is_array($payload) ? ($payload['principal'] ?? null) : null;
        $expiresAt = is_array($payload) ? ($payload['expiresAt'] ?? null) : null;
        if (
            !is_array($principal)
            || !is_int($expiresAt)
            || $expiresAt < time()
        ) {
            $this->cancel();

            return null;
        }

        try {
            return new Principal(
                $principal['accountId'] ?? 0,
                $principal['username'] ?? '',
                $principal['nickname'] ?? '',
                $principal['locale'] ?? '',
            );
        } catch (\InvalidArgumentException|\TypeError) {
            $this->cancel();

            return null;
        }
    }

    /** @return array{realmId: int, securityVersion: int}|null */
    private function pendingSecurityBinding(): ?array
    {
        $payload = $this->session->get(self::SESSION_KEY);
        $realmId = is_array($payload) ? ($payload['securityRealmId'] ?? null) : null;
        $securityVersion = is_array($payload) ? ($payload['securityVersion'] ?? null) : null;
        if (!is_int($realmId) || $realmId <= 0 || !is_int($securityVersion) || $securityVersion < 0) {
            return null;
        }

        return [
            'realmId' => $realmId,
            'securityVersion' => $securityVersion,
        ];
    }

    private function startTotp(
        Principal $principal,
        bool $remember,
        ?int $realmId = null,
        ?int $securityVersion = null,
    ): void {
        $payload = [
            'principal' => $principal->toSession(),
            'expiresAt' => time() + $this->challengeLifetime,
            'remember' => $remember,
        ];
        if ($realmId !== null && $securityVersion !== null) {
            $payload['securityRealmId'] = $realmId;
            $payload['securityVersion'] = $securityVersion;
        }

        $this->session->regenerate(true);
        $this->session->set(self::SESSION_KEY, $payload);
    }
}
