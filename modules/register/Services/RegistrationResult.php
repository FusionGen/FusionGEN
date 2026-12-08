<?php

namespace Modules\Register\Services;

final class RegistrationResult
{
    public const CREATED = 'created';
    public const PENDING = 'pending';
    public const USERNAME_UNAVAILABLE = 'username_unavailable';
    public const EMAIL_UNAVAILABLE = 'email_unavailable';
    public const INVALID_TOKEN = 'invalid_token';
    public const UNAVAILABLE = 'unavailable';

    public function __construct(
        public readonly string $status,
        public readonly ?int $accountId = null,
        public readonly bool $signedIn = false,
    ) {
    }
}
