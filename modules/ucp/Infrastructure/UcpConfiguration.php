<?php

namespace Modules\Ucp\Infrastructure;

use RuntimeException;

final class UcpConfiguration
{
    /** @param array<string, mixed> $settings */
    public function __construct(array $settings)
    {
        $showLanguageChooser = $settings['show_language_chooser'] ?? null;
        if (!is_bool($showLanguageChooser)) {
            throw new RuntimeException(
                'UCP show_language_chooser must be a boolean.',
            );
        }
        $this->showLanguageChooser = $showLanguageChooser;
        $securityEmailNotifications = $settings['security_email_notifications'] ?? true;
        if (!is_bool($securityEmailNotifications)) {
            throw new RuntimeException(
                'UCP security_email_notifications must be a boolean.',
            );
        }
        $this->securityEmailNotifications = $securityEmailNotifications;
        $notificationCooldown = $settings['suspicious_attempt_notification_cooldown'] ?? 3600;
        if (!is_int($notificationCooldown) || $notificationCooldown < 900 || $notificationCooldown > 86400) {
            throw new RuntimeException(
                'UCP suspicious_attempt_notification_cooldown must be between 900 and 86400 seconds.',
            );
        }
        $this->suspiciousAttemptNotificationCooldown = $notificationCooldown;
    }

    public readonly bool $showLanguageChooser;
    public readonly bool $securityEmailNotifications;
    public readonly int $suspiciousAttemptNotificationCooldown;
}
