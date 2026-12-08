<?php

namespace FusionGen\Authentication;

interface PasswordChanger
{
    public function changePassword(int $accountId, string $username, string $currentPassword, string $newPassword): bool;
}
