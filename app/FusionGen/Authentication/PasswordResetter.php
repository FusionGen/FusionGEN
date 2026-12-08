<?php

namespace FusionGen\Authentication;

/** Changes a password after a separately verified, one-time recovery token. */
interface PasswordResetter
{
    public function resetPassword(
        int $accountId,
        string $username,
        string $newPassword,
    ): bool;
}
