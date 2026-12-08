<?php

declare(strict_types=1);

namespace Modules\Ucp\Config;

use CodeIgniter\Events\Events as CodeIgniterEvents;
use FusionGen\Identity\Principal;
use FusionGen\Modules\Events\ModuleEventProvider;
use Modules\Ucp\Infrastructure\SecurityNotificationEvent;
use Throwable;

/** Retries due security notifications without requiring a cron job. */
final class Events implements ModuleEventProvider
{
    public function register(): void
    {
        $notifications = [
            'fusiongen.auth.totpRecoveryCodeUsed' => SecurityNotificationEvent::TotpRecoveryCodeUsed,
            'fusiongen.account.passwordChanged' => SecurityNotificationEvent::PasswordChanged,
            'fusiongen.account.totpEnabled' => SecurityNotificationEvent::TotpEnabled,
            'fusiongen.account.totpDisabled' => SecurityNotificationEvent::TotpDisabled,
            'fusiongen.account.totpRecoveryCodesRegenerated' =>
                SecurityNotificationEvent::TotpRecoveryCodesRegenerated,
            'fusiongen.account.adminPinCreated' => SecurityNotificationEvent::AdminPinCreated,
            'fusiongen.account.adminPinChanged' => SecurityNotificationEvent::AdminPinChanged,
            'fusiongen.account.adminPinReset' => SecurityNotificationEvent::AdminPinReset,
            'fusiongen.auth.suspiciousTotpAttempts' => SecurityNotificationEvent::SuspiciousTotpAttempts,
            'fusiongen.account.suspiciousAdminPinAttempts' =>
                SecurityNotificationEvent::SuspiciousAdminPinAttempts,
        ];
        foreach ($notifications as $eventName => $notification) {
            CodeIgniterEvents::on(
                $eventName,
                static function (
                    Principal $principal,
                    string $ipAddress,
                    string $userAgent,
                ) use ($notification): void {
                    try {
                        module_service('ucp', 'securityNotifications')->notify(
                            $principal,
                            $notification,
                            $ipAddress,
                            $userAgent,
                        );
                    } catch (Throwable $exception) {
                        log_message(
                            'warning',
                            'Account security notification could not be queued: {message}',
                            ['message' => $exception->getMessage()],
                        );
                    }
                },
            );
        }

        $usernameNotifications = [
            'fusiongen.auth.suspiciousPasswordAttempts' =>
                SecurityNotificationEvent::SuspiciousPasswordAttempts,
            'fusiongen.account.adminPinResetByAdministrator' =>
                SecurityNotificationEvent::AdminPinResetByAdministrator,
        ];
        foreach ($usernameNotifications as $eventName => $notification) {
            CodeIgniterEvents::on(
                $eventName,
                static function (
                    string $username,
                    string $ipAddress,
                    string $userAgent,
                ) use ($notification): void {
                    try {
                        module_service('ucp', 'securityNotifications')->notifyUsername(
                            $username,
                            $notification,
                            $ipAddress,
                            $userAgent,
                        );
                    } catch (Throwable $exception) {
                        log_message(
                            'warning',
                            'Account security notification could not be queued: {message}',
                            ['message' => $exception->getMessage()],
                        );
                    }
                },
            );
        }
    }
}
