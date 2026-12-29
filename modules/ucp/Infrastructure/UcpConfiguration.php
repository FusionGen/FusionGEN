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
        $rules = $settings['security_emails'] ?? [];
        $enabled = [];
        foreach ($rules as $name => $value) {
            if (!is_bool($value)) {
                throw new RuntimeException('Each security email setting must be a boolean.');
            }
            $enabled[$name] = $value;
        }
        $this->securityEmails = $enabled;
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

    /** @var array<string, bool> */
    private readonly array $securityEmails;

    public function allowsSecurityEmail(SecurityNotificationEvent $event): bool
    {
        return $this->securityEmailNotifications
            && ($this->securityEmails['security_email_' . $event->value] ?? true);
    }

    public readonly int $suspiciousAttemptNotificationCooldown;
}
