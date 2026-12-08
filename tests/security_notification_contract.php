<?php

declare(strict_types=1);

require __DIR__ . '/Support/render_bootstrap.php';

use FusionGen\Email\EmailMessage;
use FusionGen\Email\EmailTemplateRenderer;
use FusionGen\Rendering\SmartyRenderer;
use Modules\Ucp\Infrastructure\SecurityNotificationEvent;

require __DIR__ . '/../vendor/smarty/smarty/libs/Smarty.class.php';
require __DIR__ . '/../app/FusionGen/Localization/LanguagePhrase.php';
require __DIR__ . '/../app/FusionGen/Rendering/FusionGenSmartySecurity.php';
require __DIR__ . '/../app/FusionGen/Rendering/SmartyRenderer.php';
require __DIR__ . '/../app/FusionGen/Email/EmailMessage.php';
require __DIR__ . '/../app/FusionGen/Email/EmailTemplateRenderer.php';
require __DIR__ . '/../modules/ucp/Infrastructure/SecurityNotificationEvent.php';

$root = dirname(__DIR__);
$queue = (string) file_get_contents(
    $root . '/app/FusionGen/Email/MailQueueRepository.php',
);
$processor = (string) file_get_contents(
    $root . '/app/FusionGen/Email/MailQueueProcessor.php',
);
$scheduler = (string) file_get_contents(
    $root . '/app/FusionGen/Email/MailQueueScheduler.php',
);
$service = (string) file_get_contents(
    $root . '/modules/ucp/Services/SecurityNotificationService.php',
);
$services = (string) file_get_contents($root . '/modules/ucp/Config/Services.php');
$events = (string) file_get_contents($root . '/modules/ucp/Config/Events.php');
$migration = (string) file_get_contents(
    $root . '/app/Database/Migrations/2026-09-06-000004_CreateSecurityNotificationQueue.php',
);
$throttleMigration = (string) file_get_contents(
    $root . '/app/Database/Migrations/2026-09-06-000006_CreateSecurityNotificationThrottles.php',
);
$throttle = (string) file_get_contents(
    $root . '/modules/ucp/Infrastructure/SecurityNotificationThrottle.php',
);
$schema = (string) file_get_contents($root . '/install/SQL/database.sql');
$authController = (string) file_get_contents(
    $root . '/modules/auth/Controllers/AuthController.php',
);
$recoveryController = (string) file_get_contents(
    $root . '/modules/auth/Controllers/PasswordRecoveryController.php',
);
$settingsController = (string) file_get_contents(
    $root . '/modules/ucp/Controllers/SettingsController.php',
);
$securityController = (string) file_get_contents(
    $root . '/modules/ucp/Controllers/SecurityController.php',
);
$adminAccessController = (string) file_get_contents(
    $root . '/modules/admin/Controllers/AdminAccessController.php',
);
$adminAccountController = (string) file_get_contents(
    $root . '/modules/admin/Controllers/AccountAdminController.php',
);

foreach (['QueuedMailDispatcher', 'enqueue(new EmailMessage(', 'templateId(self::TEMPLATE)', '$event->isSuspiciousAttempt()', '$this->throttle->claim('] as $expected) {
    if (!str_contains($service, $expected)) throw new RuntimeException('Security mail integration missing: ' . $expected);
}
foreach ([
    [$authController, "'fusiongen.auth.totpRecoveryCodeUsed'"],
    [$authController, 'catch (Throwable $exception)'],
    [$settingsController, "'fusiongen.account.passwordChanged'"],
    [$recoveryController, "'fusiongen.account.passwordChanged'"],
    [$securityController, "'fusiongen.account.totpEnabled'"],
    [$securityController, "'fusiongen.account.totpDisabled'"],
    [$securityController, "'fusiongen.account.totpRecoveryCodesRegenerated'"],
    [$securityController, "'fusiongen.account.adminPinChanged'"],
    [$securityController, "'fusiongen.account.adminPinReset'"],
    [$adminAccessController, "'fusiongen.account.adminPinCreated'"],
    [$authController, "'fusiongen.auth.suspiciousPasswordAttempts'"],
    [$authController, "'fusiongen.auth.suspiciousTotpAttempts'"],
    [$securityController, "'fusiongen.account.suspiciousAdminPinAttempts'"],
    [$adminAccessController, "'fusiongen.account.suspiciousAdminPinAttempts'"],
    [$adminAccountController, "'fusiongen.account.suspiciousAdminPinAttempts'"],
    [$adminAccountController, "'fusiongen.account.adminPinResetByAdministrator'"],
    [$events, "'fusiongen.auth.totpRecoveryCodeUsed'"],
    [$events, "'fusiongen.account.passwordChanged'"],
    [$events, "'fusiongen.account.totpEnabled'"],
    [$events, "'fusiongen.account.totpDisabled'"],
    [$events, "'fusiongen.account.totpRecoveryCodesRegenerated'"],
    [$events, "'fusiongen.account.adminPinCreated'"],
    [$events, "'fusiongen.account.adminPinChanged'"],
    [$events, "'fusiongen.account.adminPinReset'"],
    [$events, "'fusiongen.auth.suspiciousPasswordAttempts'"],
    [$events, "'fusiongen.auth.suspiciousTotpAttempts'"],
    [$events, "'fusiongen.account.suspiciousAdminPinAttempts'"],
    [$events, "'fusiongen.account.adminPinResetByAdministrator'"],
    [$service, 'function notify('],
    [$service, 'function notifyUsername('],
] as [$source, $expected]) {
    if (!str_contains(preg_replace('/\\s+/', '', $source), preg_replace('/\\s+/', '', $expected))) {
        throw new RuntimeException('Recovery-code security notification is incomplete: ' . $expected);
    }
}
foreach ([
    "templateId(self::TEMPLATE)",
    'new EmailMessage(',
    "site_url('ucp/security')",
] as $expected) {
    if (!str_contains($processor . $service . $services, $expected)) {
        throw new RuntimeException('Security notification delivery is incomplete: ' . $expected);
    }
}
foreach ([
    'register_shutdown_function',
    'session_write_close()',
    'fastcgi_finish_request',
    'litespeed_finish_request',
    'flock($handle, LOCK_EX | LOCK_NB)',
] as $expected) {
    if (!str_contains($scheduler, $expected)) {
        throw new RuntimeException('Security notification background work is incomplete: ' . $expected);
    }
}
foreach ([
    'fg_security_notification_throttles',
    'SELECT *',
    'FOR UPDATE',
    'transBegin()',
    'last_notified_at',
] as $expected) {
    if (
        !str_contains($throttle . $throttleMigration . $schema, $expected)
    ) {
        throw new RuntimeException('Security notification throttling is incomplete: ' . $expected);
    }
}

foreach (['en', 'fr', 'es', 'ro', 'de'] as $locale) {
    $language = require $root . '/modules/ucp/Language/' . $locale
        . '/SecurityNotification.php';
    foreach (SecurityNotificationEvent::cases() as $event) {
        foreach ([$event->subjectKey(), $event->messageKey()] as $key) {
            if (!is_string($language[$key] ?? null) || $language[$key] === '') {
                throw new RuntimeException("Missing {$locale} security notification: {$key}");
            }
        }
        if (substr_count($language[$event->messageKey()], '%s') !== 3) {
            throw new RuntimeException(
                "Security notification placeholders are invalid: {$locale}.{$event->value}",
            );
        }
    }
}
foreach ([
    SecurityNotificationEvent::SuspiciousPasswordAttempts,
    SecurityNotificationEvent::SuspiciousTotpAttempts,
    SecurityNotificationEvent::SuspiciousAdminPinAttempts,
] as $event) {
    if (!$event->isSuspiciousAttempt()) {
        throw new RuntimeException('Suspicious-attempt notification is not throttled: ' . $event->value);
    }
}
if (SecurityNotificationEvent::PasswordChanged->isSuspiciousAttempt()) {
    throw new RuntimeException('Immediate account-change notifications must not be throttled.');
}

$compile = sys_get_temp_dir() . DIRECTORY_SEPARATOR
    . 'fusiongen-security-mail-' . bin2hex(random_bytes(8));
try {
    $message = new EmailMessage(
        'player@example.test',
        'Security <alert>',
        'Player <script>alert(1)</script>',
        'Device <img src=x onerror=alert(1)>',
        2,
        7,
        'https://example.test/ucp/security',
        'Review security',
        'de',
    );
    $output = (new EmailTemplateRenderer(
        new SmartyRenderer($compile),
        $root . '/app/Views/email_templates',
    ))->render('security_notification.tpl', $message, 'FusionGEN');
    if (
        !str_contains($output, '<html lang="de">')
        || !str_contains($output, 'Security &lt;alert&gt;')
        || !str_contains($output, 'Player &lt;script&gt;')
        || str_contains($output, '<script>')
        || str_contains($output, '<img src=x')
    ) {
        throw new RuntimeException('Security notification template does not escape untrusted data.');
    }
} finally {
    foreach (glob($compile . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
        unlink($file);
    }
    if (is_dir($compile)) {
        rmdir($compile);
    }
}

echo 'Security notification contract passed.' . PHP_EOL;
