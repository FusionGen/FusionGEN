<?php

$lang = [];

$lang['newDeviceSubject'] = 'New sign-in to your account';
$lang['newDeviceMessage'] = "A new device signed in at %s UTC.\n"
    . "IP address: %s\nDevice: %s\n\n"
    . 'If this was not you, change your password and revoke the session immediately.';
$lang['sessionRevokedSubject'] = 'A device was signed out';
$lang['sessionRevokedMessage'] = "A device session was revoked at %s UTC.\n"
    . "Request IP: %s\nRequest device: %s\n\n"
    . 'If this was not you, secure your account immediately.';
$lang['otherSessionsRevokedSubject'] = 'Other devices were signed out';
$lang['otherSessionsRevokedMessage'] = "All other device sessions were revoked at %s UTC.\n"
    . "Request IP: %s\nRequest device: %s\n\n"
    . 'If this was not you, secure your account immediately.';
$lang['totpRecoveryCodeUsedSubject'] = 'A TOTP recovery code was used';
$lang['totpRecoveryCodeUsedMessage'] = "A TOTP recovery code was used to sign in at %s UTC.\n"
    . "IP address: %s\nDevice: %s\n\nThe code has been invalidated. "
    . 'If this was not you, change your password and revoke all other sessions immediately.';
$lang['passwordChangedSubject'] = 'Your account password was changed';
$lang['passwordChangedMessage'] = "Your account password was changed at %s UTC.\n"
    . "IP address: %s\nDevice: %s\n\n"
    . 'If this was not you, begin password recovery and secure your account immediately.';
$lang['totpEnabledSubject'] = 'Two-factor authentication was enabled';
$lang['totpEnabledMessage'] = "Two-factor authentication was enabled at %s UTC.\n"
    . "IP address: %s\nDevice: %s\n\n"
    . 'If this was not you, secure your account immediately.';
$lang['totpDisabledSubject'] = 'Two-factor authentication was disabled';
$lang['totpDisabledMessage'] = "Two-factor authentication was disabled at %s UTC.\n"
    . "IP address: %s\nDevice: %s\n\n"
    . 'If this was not you, secure your account immediately.';
$lang['totpRecoveryCodesRegeneratedSubject'] = 'New TOTP recovery codes were generated';
$lang['totpRecoveryCodesRegeneratedMessage'] = "A new set of TOTP recovery codes was generated at %s UTC.\n"
    . "IP address: %s\nDevice: %s\n\nAll previous recovery codes are now invalid. "
    . 'If this was not you, secure your account immediately.';
$lang['adminPinCreatedSubject'] = 'Your ACP security password was created';
$lang['adminPinCreatedMessage'] = "Your ACP security password was created at %s UTC.\n"
    . "IP address: %s\nDevice: %s\n\n"
    . 'If this was not you, change your account password and contact the site owner immediately.';
$lang['adminPinChangedSubject'] = 'Your ACP security password was changed';
$lang['adminPinChangedMessage'] = "Your ACP security password was changed at %s UTC.\n"
    . "IP address: %s\nDevice: %s\n\n"
    . 'If this was not you, change your account password and contact the site owner immediately.';
$lang['adminPinResetSubject'] = 'Your ACP security password was reset';
$lang['adminPinResetMessage'] = "Your ACP security password was reset at %s UTC.\n"
    . "IP address: %s\nDevice: %s\n\n"
    . 'If this was not you, change your account password and contact the site owner immediately.';
$lang['adminPinResetByAdministratorSubject'] = 'Your ACP security password was reset by an administrator';
$lang['adminPinResetByAdministratorMessage'] = "An administrator reset your ACP security password at %s UTC.\n"
    . "Request IP: %s\nAdministrator device: %s\n\nYou must create a new ACP password before accessing the ACP. "
    . 'If you did not expect this, contact the site owner immediately.';
$lang['suspiciousPasswordAttemptsSubject'] = 'Suspicious password attempts were blocked';
$lang['suspiciousPasswordAttemptsMessage'] = "Repeated failed password attempts were blocked at %s UTC.\n"
    . "Source IP: %s\nDevice: %s\n\nNo successful sign-in occurred. "
    . 'If this was not you, review your account security.';
$lang['suspiciousTotpAttemptsSubject'] = 'Suspicious TOTP attempts were blocked';
$lang['suspiciousTotpAttemptsMessage'] = "Repeated failed TOTP attempts were blocked at %s UTC.\n"
    . "Source IP: %s\nDevice: %s\n\nNo successful sign-in occurred. "
    . 'If this was not you, review your account security.';
$lang['suspiciousAdminPinAttemptsSubject'] = 'Suspicious ACP security attempts were blocked';
$lang['suspiciousAdminPinAttemptsMessage'] = "Repeated failed ACP security attempts were blocked at %s UTC.\n"
    . "Source IP: %s\nDevice: %s\n\nACP access was not granted. "
    . 'If this was not you, review your account security.';
$lang['reviewSecurity'] = 'Review account security';
$lang['unknownDevice'] = 'Unknown device';

return $lang;
