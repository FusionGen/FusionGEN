<?php

return [
    'show_language_chooser' => [
        'file' => 'Config/Settings.php',
        'type' => 'boolean',
        'label' => 'Ucp.configShowLanguageChooser',
    ],
    'security_email_notifications' => [
        'file' => 'Config/Settings.php',
        'type' => 'boolean',
        'label' => 'Ucp.configSecurityEmailNotifications',
    ],
    'security_email_new_device' => [
        'file' => 'Config/SecurityEmails.php',
        'type' => 'boolean',
        'label' => 'SecurityNotification.newDeviceSubject',
    ],
    'security_email_session_revoked' => [
        'file' => 'Config/SecurityEmails.php',
        'type' => 'boolean',
        'label' => 'SecurityNotification.sessionRevokedSubject',
    ],
    'security_email_other_sessions_revoked' => [
        'file' => 'Config/SecurityEmails.php',
        'type' => 'boolean',
        'label' => 'SecurityNotification.otherSessionsRevokedSubject',
    ],
    'security_email_totp_recovery_code_used' => [
        'file' => 'Config/SecurityEmails.php',
        'type' => 'boolean',
        'label' => 'SecurityNotification.totpRecoveryCodeUsedSubject',
    ],
    'security_email_password_changed' => [
        'file' => 'Config/SecurityEmails.php',
        'type' => 'boolean',
        'label' => 'SecurityNotification.passwordChangedSubject',
    ],
    'security_email_totp_enabled' => [
        'file' => 'Config/SecurityEmails.php',
        'type' => 'boolean',
        'label' => 'SecurityNotification.totpEnabledSubject',
    ],
    'security_email_totp_disabled' => [
        'file' => 'Config/SecurityEmails.php',
        'type' => 'boolean',
        'label' => 'SecurityNotification.totpDisabledSubject',
    ],
    'security_email_totp_recovery_codes_regenerated' => [
        'file' => 'Config/SecurityEmails.php',
        'type' => 'boolean',
        'label' => 'SecurityNotification.totpRecoveryCodesRegeneratedSubject',
    ],
    'security_email_admin_pin_created' => [
        'file' => 'Config/SecurityEmails.php',
        'type' => 'boolean',
        'label' => 'SecurityNotification.adminPinCreatedSubject',
    ],
    'security_email_admin_pin_changed' => [
        'file' => 'Config/SecurityEmails.php',
        'type' => 'boolean',
        'label' => 'SecurityNotification.adminPinChangedSubject',
    ],
    'security_email_admin_pin_reset' => [
        'file' => 'Config/SecurityEmails.php',
        'type' => 'boolean',
        'label' => 'SecurityNotification.adminPinResetSubject',
    ],
    'security_email_admin_pin_reset_by_administrator' => [
        'file' => 'Config/SecurityEmails.php',
        'type' => 'boolean',
        'label' => 'SecurityNotification.adminPinResetByAdministratorSubject',
    ],
    'security_email_suspicious_password_attempts' => [
        'file' => 'Config/SecurityEmails.php',
        'type' => 'boolean',
        'label' => 'SecurityNotification.suspiciousPasswordAttemptsSubject',
    ],
    'security_email_suspicious_totp_attempts' => [
        'file' => 'Config/SecurityEmails.php',
        'type' => 'boolean',
        'label' => 'SecurityNotification.suspiciousTotpAttemptsSubject',
    ],
    'security_email_suspicious_admin_pin_attempts' => [
        'file' => 'Config/SecurityEmails.php',
        'type' => 'boolean',
        'label' => 'SecurityNotification.suspiciousAdminPinAttemptsSubject',
    ],
    'suspicious_attempt_notification_cooldown' => [
        'file' => 'Config/Settings.php',
        'type' => 'integer',
        'label' => 'Ucp.configSuspiciousAttemptNotificationCooldown',
        'min' => 900,
        'max' => 86400,
    ],
];
