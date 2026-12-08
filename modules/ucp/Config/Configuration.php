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
    'suspicious_attempt_notification_cooldown' => [
        'file' => 'Config/Settings.php',
        'type' => 'integer',
        'label' => 'Ucp.configSuspiciousAttemptNotificationCooldown',
        'min' => 900,
        'max' => 86400,
    ],
];
