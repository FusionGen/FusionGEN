<?php

declare(strict_types=1);

namespace Modules\Auth\Infrastructure;

use CodeIgniter\HTTP\ResponseInterface;
use Config\Cookie;
use FusionGen\Authentication\AccountSessionGuard;
use FusionGen\Authentication\AccountDeviceSessionRegistry;
use FusionGen\Authentication\LoginService;
use FusionGen\Identity\IdentityService;
use FusionGen\Identity\Principal;
use Throwable;

/** Issues, rotates and revokes realm-scoped persistent sign-in tokens. */
final class RememberMeService
{
    public function __construct(
        private readonly RememberTokenStore $tokens,
        private readonly RememberedAccountReader $accounts,
        private readonly AccountSessionGuard $sessions,
        private readonly IdentityService $identity,
        private readonly LoginService $login,
        private readonly RememberMeConfiguration $configuration,
        private readonly Cookie $cookies,
        private readonly AccountDeviceSessionRegistry $deviceSessions,
        private readonly RememberMeTokenCodec $codec = new RememberMeTokenCodec(),
    ) {
    }

    public function cookieName(): string
    {
        return $this->configuration->cookieName;
    }

    public function enabled(): bool
    {
        return $this->configuration->enabled;
    }

    public function issue(
        Principal $principal,
        ?string $existingCookie,
        ResponseInterface $response,
    ): bool {
        if (!$this->configuration->enabled) {
            $this->forget($existingCookie, $response);

            return false;
        }

        $existing = is_string($existingCookie)
            ? $this->codec->decode($existingCookie)
            : null;
        if ($existing !== null) {
            $this->tokens->revokeSelector($existing['selectorHash']);
            $this->deviceSessions->revokeRememberToken($existing['selectorHash']);
        }

        try {
            $realmId = $this->sessions->realmId();
            $securityVersion = $this->sessions->version($principal->accountId);
            $generated = $this->codec->generate();
            $token = new RememberToken(
                $generated['selectorHash'],
                $generated['validatorHash'],
                $realmId,
                $principal->accountId,
                $securityVersion,
                time() + $this->configuration->lifetime,
            );
            $this->tokens->purgeExpired(time());
            if (!$this->tokens->store($token, $this->configuration->maximumTokens)) {
                $this->expireCookie($response);

                return false;
            }
            $this->setCookie($response, $generated['cookie']);
            $this->deviceSessions->bindRememberToken(
                $realmId,
                $principal->accountId,
                $securityVersion,
                $token->selectorHash,
                $token->expiresAt,
            );

            return true;
        } catch (Throwable) {
            $this->expireCookie($response);

            return false;
        }
    }

    public function restore(?string $cookie, ResponseInterface $response): bool
    {
        if (
            !$this->configuration->enabled
            || !is_string($cookie)
            || $cookie === ''
            || $this->identity->current() !== null
        ) {
            return false;
        }

        $decoded = $this->codec->decode($cookie);
        if ($decoded === null) {
            $this->expireCookie($response);

            return false;
        }

        $token = $this->tokens->find($decoded['selectorHash']);
        if ($token === null) {
            $this->expireCookie($response);

            return false;
        }
        if (!hash_equals($token->validatorHash, $decoded['validatorHash'])) {
            $this->tokens->revokeAccount($token->realmId, $token->accountId);
            $this->expireCookie($response);

            return false;
        }
        if (
            $token->expiresAt <= time()
            || !$this->sessions->valid(
                $token->realmId,
                $token->accountId,
                $token->securityVersion,
            )
        ) {
            $this->tokens->revokeAccount($token->realmId, $token->accountId);
            $this->expireCookie($response);

            return false;
        }

        $principal = $this->accounts->principal($token->accountId);
        if ($principal === null) {
            $this->tokens->revokeAccount($token->realmId, $token->accountId);
            $this->expireCookie($response);

            return false;
        }

        $replacement = null;
        try {
            $generated = $this->codec->generate();
            $replacement = new RememberToken(
                $generated['selectorHash'],
                $generated['validatorHash'],
                $token->realmId,
                $token->accountId,
                $token->securityVersion,
                time() + $this->configuration->lifetime,
            );
            if (!$this->tokens->rotate(
                $token->selectorHash,
                $replacement,
                $this->configuration->maximumTokens,
            )) {
                $this->expireCookie($response);

                return false;
            }
            $this->deviceSessions->revokeRememberToken($token->selectorHash);

            if ($this->login->beginRememberedTotp(
                $principal,
                $token->realmId,
                $token->securityVersion,
            )) {
                $this->setCookie($response, $generated['cookie']);
                $this->deviceSessions->bindRememberToken(
                    $replacement->realmId,
                    $replacement->accountId,
                    $replacement->securityVersion,
                    $replacement->selectorHash,
                    $replacement->expiresAt,
                );

                return true;
            }
            if (!$this->identity->resume(
                $principal,
                $token->realmId,
                $token->securityVersion,
            )) {
                $this->tokens->revokeSelector($replacement->selectorHash);
                $this->expireCookie($response);

                return false;
            }
            $this->setCookie($response, $generated['cookie']);
            $this->deviceSessions->bindRememberToken(
                $replacement->realmId,
                $replacement->accountId,
                $replacement->securityVersion,
                $replacement->selectorHash,
                $replacement->expiresAt,
            );

            return true;
        } catch (Throwable) {
            $this->login->cancel();
            $this->tokens->revokeSelector(
                $replacement?->selectorHash ?? $token->selectorHash,
            );
            $this->expireCookie($response);

            return false;
        }
    }

    public function forget(?string $cookie, ResponseInterface $response): void
    {
        if (is_string($cookie)) {
            $decoded = $this->codec->decode($cookie);
            if ($decoded !== null) {
                $this->tokens->revokeSelector($decoded['selectorHash']);
                $this->deviceSessions->revokeRememberToken($decoded['selectorHash']);
            }
        }

        $this->expireCookie($response);
    }

    private function setCookie(ResponseInterface $response, string $value): void
    {
        $response->setCookie([
            'name' => $this->configuration->cookieName,
            'value' => $value,
            'expire' => $this->configuration->lifetime,
            'domain' => $this->cookies->domain,
            'path' => $this->cookies->path,
            'prefix' => $this->cookies->prefix,
            'secure' => $this->cookies->secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    private function expireCookie(ResponseInterface $response): void
    {
        $response->deleteCookie(
            $this->configuration->cookieName,
            $this->cookies->domain,
            $this->cookies->path,
            $this->cookies->prefix,
        );
    }
}
