<?php

declare(strict_types=1);

namespace FusionGen\Audit;

/** Events which are safe to expose to the authenticated account owner. */
enum AccountActivityEvent: string
{
    case SignedIn = 'signed_in';
    case SignedOut = 'signed_out';
    case ProfileUpdated = 'profile_updated';
    case PasswordChanged = 'password_changed';
    case AvatarChanged = 'avatar_changed';
    case ExpansionChanged = 'expansion_changed';
    case TotpEnabled = 'totp_enabled';
    case TotpDisabled = 'totp_disabled';
    case TotpRecoveryCodeUsed = 'totp_recovery_code_used';
    case TotpRecoveryCodesRegenerated = 'totp_recovery_codes_regenerated';
    case AdminPinCreated = 'admin_pin_created';
    case AdminPinChanged = 'admin_pin_changed';
    case AdminPinReset = 'admin_pin_reset';
    case DeviceSessionCreated = 'device_session_created';
    case DeviceSessionRevoked = 'device_session_revoked';
    case OtherDeviceSessionsRevoked = 'other_device_sessions_revoked';

    public function languageKey(): string
    {
        return match ($this) {
            self::SignedIn => 'AccountActivity.signedIn',
            self::SignedOut => 'AccountActivity.signedOut',
            self::ProfileUpdated => 'AccountActivity.profileUpdated',
            self::PasswordChanged => 'AccountActivity.passwordChanged',
            self::AvatarChanged => 'AccountActivity.avatarChanged',
            self::ExpansionChanged => 'AccountActivity.expansionChanged',
            self::TotpEnabled => 'AccountActivity.totpEnabled',
            self::TotpDisabled => 'AccountActivity.totpDisabled',
            self::TotpRecoveryCodeUsed => 'AccountActivity.totpRecoveryCodeUsed',
            self::TotpRecoveryCodesRegenerated => 'AccountActivity.totpRecoveryCodesRegenerated',
            self::AdminPinCreated => 'AccountActivity.adminPinCreated',
            self::AdminPinChanged => 'AccountActivity.adminPinChanged',
            self::AdminPinReset => 'AccountActivity.adminPinReset',
            self::DeviceSessionCreated => 'AccountActivity.deviceSessionCreated',
            self::DeviceSessionRevoked => 'AccountActivity.deviceSessionRevoked',
            self::OtherDeviceSessionsRevoked => 'AccountActivity.otherDeviceSessionsRevoked',
        };
    }
}
