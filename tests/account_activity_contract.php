<?php

declare(strict_types=1);

use FusionGen\Audit\AccountActivityEvent;

require __DIR__ . '/../vendor/autoload.php';

$root = dirname(__DIR__);
$auditRoot = $root . '/app/FusionGen/Audit';
$logger = (string) file_get_contents($auditRoot . '/AccountActivityLogger.php');
$repository = (string) file_get_contents($auditRoot . '/AccountActivityRepository.php');
$services = (string) file_get_contents($root . '/app/Config/Services.php');
$auth = (string) file_get_contents($root . '/modules/auth/Controllers/AuthController.php');
$remember = (string) file_get_contents($root . '/app/Filters/RememberMeFilter.php');
$deviceSessionsFilter = (string) file_get_contents(
    $root . '/app/Filters/AccountDeviceSessionFilter.php',
);
$settings = (string) file_get_contents($root . '/modules/ucp/Controllers/SettingsController.php');
$security = (string) file_get_contents($root . '/modules/ucp/Controllers/SecurityController.php');
$passwordRecovery = (string) file_get_contents(
    $root . '/modules/auth/Controllers/PasswordRecoveryController.php',
);
$avatar = (string) file_get_contents($root . '/modules/ucp/Controllers/AvatarController.php');
$expansion = (string) file_get_contents($root . '/modules/ucp/Controllers/ExpansionController.php');
$adminAccess = (string) file_get_contents($root . '/modules/admin/Controllers/AdminAccessController.php');
$adminAccount = (string) file_get_contents($root . '/modules/admin/Controllers/AccountAdminController.php');
$overview = (string) file_get_contents($root . '/modules/ucp/Views/overview.tpl');
$migration = (string) file_get_contents(
    $root . '/app/Database/Migrations/2026-09-06-000001_OptimizeAccountActivityLog.php',
);
$schema = (string) file_get_contents($root . '/install/SQL/database.sql');

$expectedEvents = [
    'signed_in',
    'signed_out',
    'profile_updated',
    'password_changed',
    'avatar_changed',
    'expansion_changed',
    'totp_enabled',
    'totp_disabled',
    'totp_recovery_code_used',
    'totp_recovery_codes_regenerated',
    'admin_pin_created',
    'admin_pin_changed',
    'admin_pin_reset',
    'device_session_created',
    'device_session_revoked',
    'other_device_sessions_revoked',
];
if (array_column(AccountActivityEvent::cases(), 'value') !== $expectedEvents) {
    throw new RuntimeException('The account activity event allowlist is incomplete.');
}

foreach ([
    "'account'",
    "'realm:' . \$this->realmId",
    'CmsAuditLogger::STATUS_SUCCEED',
    'lang($event->languageKey())',
] as $expected) {
    if (!str_contains($logger, $expected)) {
        throw new RuntimeException('Account activity logging is incomplete: ' . $expected);
    }
}
foreach ([
    "->select('*')",
    "->where('module', 'account')",
    "->where('type', \$this->realmType())",
    "->where('user_id', \$accountId)",
    "->whereIn('event', \$events)",
    "->orderBy('time', 'DESC')",
    'MAXIMUM_LIMIT',
] as $expected) {
    if (!str_contains($repository, $expected)) {
        throw new RuntimeException('Account activity reads are incomplete: ' . $expected);
    }
}
foreach ([
    'public static function accountActivityLogger',
    'public static function accountActivityRepository',
] as $expected) {
    if (!str_contains($services, $expected)) {
        throw new RuntimeException('Account activity service wiring is missing: ' . $expected);
    }
}
foreach ([
    [$auth, 'AccountActivityEvent::SignedIn'],
    [$auth, 'AccountActivityEvent::SignedOut'],
    [$remember, 'AccountActivityEvent::SignedIn'],
    [$settings, 'AccountActivityEvent::ProfileUpdated'],
    [$settings, 'AccountActivityEvent::PasswordChanged'],
    [$passwordRecovery, 'AccountActivityEvent::PasswordChanged'],
    [$security, 'AccountActivityEvent::TotpEnabled'],
    [$security, 'AccountActivityEvent::TotpDisabled'],
    [$auth, 'AccountActivityEvent::TotpRecoveryCodeUsed'],
    [$security, 'AccountActivityEvent::TotpRecoveryCodesRegenerated'],
    [$security, 'AccountActivityEvent::AdminPinChanged'],
    [$security, 'AccountActivityEvent::AdminPinReset'],
    [$security, 'AccountActivityEvent::DeviceSessionRevoked'],
    [$security, 'AccountActivityEvent::OtherDeviceSessionsRevoked'],
    [$deviceSessionsFilter, 'AccountActivityEvent::DeviceSessionCreated'],
    [$avatar, 'AccountActivityEvent::AvatarChanged'],
    [$expansion, 'AccountActivityEvent::ExpansionChanged'],
    [$adminAccess, 'AccountActivityEvent::AdminPinCreated'],
    [$adminAccount, 'AccountActivityEvent::AdminPinReset'],
] as [$source, $event]) {
    if (!str_contains($source, $event)) {
        throw new RuntimeException('Account activity producer is missing: ' . $event);
    }
}
foreach (['ucp-activity-list', '$activity.title', '$activity.time', '$activity.ip'] as $expected) {
    if (!str_contains($overview, $expected)) {
        throw new RuntimeException('Recent account activity view is incomplete: ' . $expected);
    }
}
if (!str_contains($migration, 'account_activity') || !str_contains($schema, 'INDEX `account_activity`')) {
    throw new RuntimeException('The account activity query index is missing.');
}

foreach (['en', 'fr', 'es', 'ro', 'de'] as $locale) {
    $language = require $root . '/app/Language/' . $locale . '/AccountActivity.php';
    foreach (AccountActivityEvent::cases() as $event) {
        $key = substr($event->languageKey(), strlen('AccountActivity.'));
        if (!is_string($language[$key] ?? null) || $language[$key] === '') {
            throw new RuntimeException('Account activity translation is missing: ' . $locale . '.' . $key);
        }
    }
}

echo 'Account activity contract passed.' . PHP_EOL;
