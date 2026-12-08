<?php

namespace Modules\Auth\Infrastructure;

use FusionGen\Authentication\CredentialVerifier;
use FusionGen\Authentication\PasswordRecoveryRateLimiter;
use FusionGen\Authentication\PasswordRecoveryRepository;
use FusionGen\Authentication\PasswordResetter;
use FusionGen\Authentication\RecoveryAccountRepository;
use FusionGen\Email\QueuedMailDispatcher;

/** Orchestrates generic, one-time recovery requests without revealing account existence. */
final class PasswordRecoveryService
{
    public function __construct(
        private readonly RecoveryAccountRepository $accounts,
        private readonly PasswordRecoveryRepository $tokens,
        private readonly PasswordRecoveryRateLimiter $limiter,
        private readonly QueuedMailDispatcher $mail,
        private readonly CredentialVerifier $credentials,
    ) {
    }

    public function request(
        string $email,
        string $ipAddress,
        string $subject,
        string $message,
        string $actionLabel,
        string $resetUrl,
        string $locale = 'en',
    ): void {
        if (!$this->limiter->permit($ipAddress, $email)) {
            return;
        }

        $this->mail->enqueuePasswordRecovery(
            $email,
            $this->ipHash($ipAddress),
            $subject,
            $message,
            $actionLabel,
            $resetUrl,
            $locale,
        );
    }

    public function reset(string $token, string $newPassword): ?RecoveryAccount
    {
        $recovery = $this->tokens->claim($token, 3600);
        if ($recovery === null || !$this->credentials instanceof PasswordResetter) {
            return null;
        }

        $account = $this->accounts->findByUsername($recovery->username);
        if (
            $account === null ||
            !hash_equals(strtolower($recovery->email), strtolower($account->email))
        ) {
            return null;
        }

        return $this->credentials->resetPassword(
            $account->id,
            $account->username,
            $newPassword,
        ) ? $account : null;
    }

    private function ipHash(string $ipAddress): string
    {
        return hash('sha256', $ipAddress);
    }
}
