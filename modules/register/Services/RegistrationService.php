<?php

namespace Modules\Register\Services;

use FusionGen\Authentication\LoginService;
use FusionGen\Email\EmailMessage;
use FusionGen\Email\QueuedMailDispatcher;
use FusionGen\Realms\RealmDescriptor;
use Modules\Register\Domain\AccountCreatedEvent;
use Modules\Register\Infrastructure\EmulatorAccountRegistrar;
use Modules\Register\Infrastructure\PendingRegistrationRepository;
use Modules\Register\Infrastructure\RegistrationConfiguration;
use Throwable;

/** Coordinates immediate and email-activated account creation. */
final class RegistrationService
{
    public function __construct(
        private readonly ?EmulatorAccountRegistrar $accounts,
        private readonly PendingRegistrationRepository $pending,
        private readonly QueuedMailDispatcher $mail,
        private readonly LoginService $login,
        private readonly RegistrationConfiguration $configuration,
        private readonly RegistrationEventDispatcher $events,
        private readonly ?RealmDescriptor $realm,
        private readonly int $expansion,
    ) {
    }

    public function usernameAvailable(string $username): bool
    {
        return $this->accounts?->usernameAvailable($username) ?? false;
    }

    public function emailAvailable(string $email): bool
    {
        return $this->accounts?->emailAvailable($email) ?? false;
    }

    public function register(
        string $username,
        string $email,
        string $password,
        string $ipAddress,
        string $activationUrl,
        string $subject,
        string $message,
        string $actionLabel,
        string $locale = 'en',
        ?int $referrerId = null,
    ): RegistrationResult {
        if ($this->accounts === null) {
            return new RegistrationResult(RegistrationResult::UNAVAILABLE);
        }
        if (!$this->accounts->usernameAvailable($username)) {
            return new RegistrationResult(
                RegistrationResult::USERNAME_UNAVAILABLE,
            );
        }
        if (!$this->accounts->emailAvailable($email)) {
            return new RegistrationResult(RegistrationResult::EMAIL_UNAVAILABLE);
        }

        if ($this->configuration->emailActivation) {
            try {
                $token = $this->pending->create(
                    $username,
                    $email,
                    $password,
                    $ipAddress,
                    $this->configuration->activationLifetime,
                    $referrerId,
                );
                $url = rtrim($activationUrl, '/') . '/' . rawurlencode($token);
                if (!$this->mail->enqueue(new EmailMessage(
                    $email,
                    $subject,
                    $username,
                    $message,
                    1,
                    null,
                    $url,
                    $actionLabel,
                    $locale,
                ))) {
                    $this->pending->removeToken($token);

                    return new RegistrationResult(
                        RegistrationResult::UNAVAILABLE,
                    );
                }

                return new RegistrationResult(RegistrationResult::PENDING);
            } catch (Throwable) {
                return new RegistrationResult(RegistrationResult::UNAVAILABLE);
            }
        }

        return $this->create($username, $email, $password, $ipAddress, $referrerId);
    }

    public function activate(string $token, string $ipAddress): RegistrationResult
    {
        if ($this->accounts === null) {
            return new RegistrationResult(RegistrationResult::UNAVAILABLE);
        }

        $registration = $this->pending->claim(strtolower($token));
        if ($registration === null) {
            return new RegistrationResult(RegistrationResult::INVALID_TOKEN);
        }
        if (!$this->accounts->usernameAvailable($registration->username)) {
            $this->pending->complete($registration->tokenHash);

            return new RegistrationResult(
                RegistrationResult::USERNAME_UNAVAILABLE,
            );
        }
        if (!$this->accounts->emailAvailable($registration->email)) {
            $this->pending->complete($registration->tokenHash);

            return new RegistrationResult(RegistrationResult::EMAIL_UNAVAILABLE);
        }

        $result = $this->create(
            $registration->username,
            $registration->email,
            $registration->password,
            $ipAddress,
            $registration->referrerId,
        );
        if ($result->status === RegistrationResult::CREATED) {
            $this->pending->complete($registration->tokenHash);
        } else {
            $this->pending->release($registration->tokenHash);
        }

        return $result;
    }

    private function create(
        string $username,
        string $email,
        string $password,
        string $ipAddress,
        ?int $referrerId = null,
    ): RegistrationResult {
        $accountId = $this->accounts?->create(
            $username,
            $email,
            $password,
            $ipAddress,
            $this->expansion,
        );
        if ($accountId === null) {
            return new RegistrationResult(RegistrationResult::UNAVAILABLE);
        }

        if ($this->realm !== null) {
            $this->events->accountCreated(new AccountCreatedEvent(
                $accountId,
                strtoupper($username),
                $this->realm->id,
                $this->realm->emulator,
                $this->expansion,
                $referrerId,
            ));
        }

        $signedIn = $this->login->attempt($username, $password);

        return new RegistrationResult(
            RegistrationResult::CREATED,
            $accountId,
            $signedIn,
        );
    }
}
