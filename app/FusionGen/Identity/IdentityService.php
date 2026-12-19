<?php

namespace FusionGen\Identity;

use Closure;
use FusionGen\Authentication\AccountSessionGuard;
use Throwable;

final class IdentityService
{
    private const SESSION_KEY = 'fusiongen.identity';
    private const NEW_LOGIN_NOTICE_KEY = 'fusiongen.identity.new_login_notice';
    private const ADMIN_ACCESS_KEY = 'fusiongen.admin_access';
    private const ADMIN_PENDING_KEY = 'fusiongen.admin_pending';

    /** @var (Closure(): AccountSessionGuard)|null */
    private readonly ?Closure $guardFactory;
    private ?AccountSessionGuard $guard = null;
    private ?string $validatedFingerprint = null;
    private ?Principal $validatedPrincipal = null;

    /** @param (Closure(): AccountSessionGuard)|null $guardFactory */
    public function __construct(
        private readonly IdentitySession $session,
        ?Closure $guardFactory = null,
    ) {
        $this->guardFactory = $guardFactory;
    }

    public function current(): ?Principal
    {
        $payload = $this->session->get(self::SESSION_KEY);
        if (!is_array($payload)) {
            $this->clearCache();

            return null;
        }

        if (
            !isset(
                $payload['accountId'],
                $payload['username'],
                $payload['nickname'],
                $payload['locale'],
                $payload['securityRealmId'],
                $payload['securityVersion'],
            )
            || !is_int($payload['accountId'])
            || !is_string($payload['username'])
            || !is_string($payload['nickname'])
            || !is_string($payload['locale'])
            || !is_int($payload['securityRealmId'])
            || !is_int($payload['securityVersion'])
        ) {
            $this->discard();

            return null;
        }

        $fingerprint = $this->fingerprint($payload);
        if (
            hash_equals($fingerprint, $this->validatedFingerprint ?? '')
            && $this->validatedPrincipal !== null
        ) {
            return $this->validatedPrincipal;
        }

        try {
            $guard = $this->guard();
            if ($guard === null) {
                if (
                    $payload['securityRealmId'] !== 0
                    || $payload['securityVersion'] !== 0
                ) {
                    $this->discard();

                    return null;
                }
            } elseif (!$guard->valid(
                $payload['securityRealmId'],
                $payload['accountId'],
                $payload['securityVersion'],
            )) {
                $this->discard();

                return null;
            }

            $principal = new Principal(
                $payload['accountId'],
                $payload['username'],
                $payload['nickname'],
                $payload['locale'],
            );
        } catch (Throwable) {
            $this->discard();

            return null;
        }

        $this->validatedFingerprint = $fingerprint;
        $this->validatedPrincipal = $principal;

        return $principal;
    }

    public function signIn(Principal $principal): void
    {
        $this->clearAdminAccess();
        $guard = $this->guard();
        $realmId = $guard?->realmId() ?? 0;
        $securityVersion = $guard?->version($principal->accountId) ?? 0;
        $this->writeIdentity($principal, $realmId, $securityVersion, true, true);
    }

    /** Restores an identity only at the realm/version already verified by a persistent token. */
    public function resume(
        Principal $principal,
        int $realmId,
        int $securityVersion,
        bool $notifyNewLogin = true,
    ): bool {
        $guard = $this->guard();
        if (
            $guard === null
            || !$guard->valid($realmId, $principal->accountId, $securityVersion)
        ) {
            return false;
        }

        $this->clearAdminAccess();
        $this->writeIdentity($principal, $realmId, $securityVersion, false, $notifyNewLogin);

        return $this->current() !== null;
    }

    private function writeIdentity(
        Principal $principal,
        int $realmId,
        int $securityVersion,
        bool $cache,
        bool $notifyNewLogin,
    ): void {
        $payload = $principal->toSession() + [
            'securityRealmId' => $realmId,
            'securityVersion' => $securityVersion,
        ];

        $this->session->regenerate(true);
        $this->session->set(self::SESSION_KEY, $payload);
        if ($notifyNewLogin) {
            $this->session->set(self::NEW_LOGIN_NOTICE_KEY, true);
        } else {
            $this->session->remove(self::NEW_LOGIN_NOTICE_KEY);
        }
        if ($cache) {
            $this->validatedFingerprint = $this->fingerprint($payload);
            $this->validatedPrincipal = $principal;

            return;
        }

        $this->clearCache();
    }

    public function signOut(): void
    {
        $this->session->remove(self::SESSION_KEY);
        $this->session->remove(self::NEW_LOGIN_NOTICE_KEY);
        $this->clearAdminAccess();
        $this->session->regenerate(true);
        $this->clearCache();
    }

    /** A login queues at most one notice, even when CI4 rotates the PHP session ID. */
    public function consumeNewLoginNotification(): bool
    {
        if ($this->session->get(self::NEW_LOGIN_NOTICE_KEY) !== true || $this->current() === null) {
            return false;
        }

        $this->session->remove(self::NEW_LOGIN_NOTICE_KEY);

        return true;
    }

    /** Updates the authenticated user's non-sensitive locale without rotating their session. */
    public function updateLocale(string $locale): void
    {
        $principal = $this->current();
        if ($principal === null) {
            return;
        }

        $this->updatePrincipal(new Principal(
            $principal->accountId,
            $principal->username,
            $principal->nickname,
            $locale,
        ));
    }

    /** Refreshes non-secret profile data after an authenticated account update. */
    public function updateProfile(string $nickname, string $locale): void
    {
        $principal = $this->current();
        if ($principal === null) {
            return;
        }

        $this->updatePrincipal(new Principal(
            $principal->accountId,
            $principal->username,
            $nickname,
            $locale,
        ));
    }

    private function guard(): ?AccountSessionGuard
    {
        if ($this->guard !== null || $this->guardFactory === null) {
            return $this->guard;
        }

        return $this->guard = ($this->guardFactory)();
    }

    private function updatePrincipal(Principal $principal): void
    {
        $payload = $this->session->get(self::SESSION_KEY);
        if (!is_array($payload)) {
            $this->discard();

            return;
        }

        $payload = $principal->toSession() + [
            'securityRealmId' => $payload['securityRealmId'] ?? -1,
            'securityVersion' => $payload['securityVersion'] ?? -1,
        ];
        $this->session->set(self::SESSION_KEY, $payload);
        $this->validatedFingerprint = $this->fingerprint($payload);
        $this->validatedPrincipal = $principal;
    }

    private function discard(): void
    {
        $this->session->remove(self::SESSION_KEY);
        $this->session->remove(self::NEW_LOGIN_NOTICE_KEY);
        $this->clearAdminAccess();
        $this->session->regenerate(true);
        $this->clearCache();
    }

    private function clearCache(): void
    {
        $this->validatedFingerprint = null;
        $this->validatedPrincipal = null;
    }

    private function clearAdminAccess(): void
    {
        $this->session->remove(self::ADMIN_ACCESS_KEY);
        $this->session->remove(self::ADMIN_PENDING_KEY);
    }

    /** @param array<string, mixed> $payload */
    private function fingerprint(array $payload): string
    {
        return hash('sha256', serialize([
            $payload['accountId'],
            $payload['username'],
            $payload['nickname'],
            $payload['locale'],
            $payload['securityRealmId'],
            $payload['securityVersion'],
        ]));
    }
}
