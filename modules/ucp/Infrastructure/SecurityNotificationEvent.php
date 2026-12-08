<?php

declare(strict_types=1);

namespace Modules\Ucp\Infrastructure;

enum SecurityNotificationEvent: string
{
    case NewDevice = 'new_device';
    case SessionRevoked = 'session_revoked';
    case OtherSessionsRevoked = 'other_sessions_revoked';
    case TotpRecoveryCodeUsed = 'totp_recovery_code_used';
    case PasswordChanged = 'password_changed';
    case TotpEnabled = 'totp_enabled';
    case TotpDisabled = 'totp_disabled';
    case TotpRecoveryCodesRegenerated = 'totp_recovery_codes_regenerated';
    case AdminPinCreated = 'admin_pin_created';
    case AdminPinChanged = 'admin_pin_changed';
    case AdminPinReset = 'admin_pin_reset';
    case AdminPinResetByAdministrator = 'admin_pin_reset_by_administrator';
    case SuspiciousPasswordAttempts = 'suspicious_password_attempts';
    case SuspiciousTotpAttempts = 'suspicious_totp_attempts';
    case SuspiciousAdminPinAttempts = 'suspicious_admin_pin_attempts';

    public function subjectKey(): string
    {
        return match ($this) {
            self::NewDevice => 'newDeviceSubject',
            self::SessionRevoked => 'sessionRevokedSubject',
            self::OtherSessionsRevoked => 'otherSessionsRevokedSubject',
            self::TotpRecoveryCodeUsed => 'totpRecoveryCodeUsedSubject',
            self::PasswordChanged => 'passwordChangedSubject',
            self::TotpEnabled => 'totpEnabledSubject',
            self::TotpDisabled => 'totpDisabledSubject',
            self::TotpRecoveryCodesRegenerated => 'totpRecoveryCodesRegeneratedSubject',
            self::AdminPinCreated => 'adminPinCreatedSubject',
            self::AdminPinChanged => 'adminPinChangedSubject',
            self::AdminPinReset => 'adminPinResetSubject',
            self::AdminPinResetByAdministrator => 'adminPinResetByAdministratorSubject',
            self::SuspiciousPasswordAttempts => 'suspiciousPasswordAttemptsSubject',
            self::SuspiciousTotpAttempts => 'suspiciousTotpAttemptsSubject',
            self::SuspiciousAdminPinAttempts => 'suspiciousAdminPinAttemptsSubject',
        };
    }

    public function messageKey(): string
    {
        return match ($this) {
            self::NewDevice => 'newDeviceMessage',
            self::SessionRevoked => 'sessionRevokedMessage',
            self::OtherSessionsRevoked => 'otherSessionsRevokedMessage',
            self::TotpRecoveryCodeUsed => 'totpRecoveryCodeUsedMessage',
            self::PasswordChanged => 'passwordChangedMessage',
            self::TotpEnabled => 'totpEnabledMessage',
            self::TotpDisabled => 'totpDisabledMessage',
            self::TotpRecoveryCodesRegenerated => 'totpRecoveryCodesRegeneratedMessage',
            self::AdminPinCreated => 'adminPinCreatedMessage',
            self::AdminPinChanged => 'adminPinChangedMessage',
            self::AdminPinReset => 'adminPinResetMessage',
            self::AdminPinResetByAdministrator => 'adminPinResetByAdministratorMessage',
            self::SuspiciousPasswordAttempts => 'suspiciousPasswordAttemptsMessage',
            self::SuspiciousTotpAttempts => 'suspiciousTotpAttemptsMessage',
            self::SuspiciousAdminPinAttempts => 'suspiciousAdminPinAttemptsMessage',
        };
    }

    public function isSuspiciousAttempt(): bool
    {
        return match ($this) {
            self::SuspiciousPasswordAttempts,
            self::SuspiciousTotpAttempts,
            self::SuspiciousAdminPinAttempts => true,
            default => false,
        };
    }
}
