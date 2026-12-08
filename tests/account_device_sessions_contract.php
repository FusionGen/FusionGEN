<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$registry = (string) file_get_contents(
    $root . '/app/FusionGen/Authentication/AccountDeviceSessionRegistry.php',
);
$filter = (string) file_get_contents(
    $root . '/app/Filters/AccountDeviceSessionFilter.php',
);
$filters = (string) file_get_contents($root . '/app/Config/Filters.php');
$migration = (string) file_get_contents(
    $root . '/app/Database/Migrations/2026-09-06-000003_CreateAccountDeviceSessions.php',
);
$installer = (string) file_get_contents($root . '/install/SQL/database.sql');
$remember = (string) file_get_contents(
    $root . '/modules/auth/Infrastructure/RememberMeService.php',
);
$rememberStore = (string) file_get_contents(
    $root . '/modules/auth/Infrastructure/RememberTokenRepository.php',
);
$controller = (string) file_get_contents(
    $root . '/modules/ucp/Controllers/SecurityController.php',
);
$routes = (string) file_get_contents($root . '/modules/ucp/Config/Routes.php');
$template = (string) file_get_contents($root . '/modules/ucp/Views/security.tpl');

foreach ([
    "hash_hmac('sha256', \$sessionId, \$key)",
    "hash_hkdf(",
    "->select('*')",
    "->where('realm_id', \$realmId)",
    "->where('account_id', \$accountId)",
    "hash_equals(\$this->currentHash() ?? '', \$sessionHash)",
    "'revoked_at' => gmdate('Y-m-d H:i:s')",
    'private function purgeExpired(): void',
    'AccountDeviceSessionState::Created',
    'consumeDeferredCreated',
] as $expected) {
    if (!str_contains($registry, $expected)) {
        throw new RuntimeException('Device-session hardening is incomplete: ' . $expected);
    }
}
if (str_contains($migration, 'session_id') || str_contains($installer, '`session_id`')) {
    throw new RuntimeException('Raw CI4 session IDs must never be persisted.');
}
foreach ([
    'fg_account_sessions',
    'session_hash',
    'remember_selector_hash',
    'security_version',
    'revoked_at',
] as $column) {
    if (!str_contains($migration, $column) || !str_contains($installer, $column)) {
        throw new RuntimeException('Device-session schema is incomplete: ' . $column);
    }
}
if (
    !str_contains($filter, 'AccountDeviceSessionState::Revoked')
    || !str_contains($filter, "service('identity')->signOut()")
    || !str_contains($filters, "'accountsessions',")
    || strpos($filters, "'rememberme',") > strpos($filters, "'accountsessions',")
) {
    throw new RuntimeException('Device-session revocation filter is not ordered safely.');
}
foreach (['bindRememberToken(', 'revokeRememberToken('] as $integration) {
    if (!str_contains($remember, $integration)) {
        throw new RuntimeException('Remember-me device binding is incomplete: ' . $integration);
    }
}
if (!str_contains($rememberStore, 'revokeAccountExcept(')) {
    throw new RuntimeException('Other-device logout would revoke the current remember token.');
}
foreach ([
    'revokeSession(string $sessionHash)',
    "'session_hash' => 'required|regex_match[/^[a-f0-9]{64}$/D]'",
    'revokeOtherSessions()',
    "getMethod() !== 'POST'",
] as $boundary) {
    if (!str_contains($controller, $boundary)) {
        throw new RuntimeException('UCP session boundary is incomplete: ' . $boundary);
    }
}
if (
    !str_contains($routes, "'permission:ucp.update_account'")
    || substr_count($routes, 'ucp/security/sessions/') < 2
    || substr_count($template, 'data-session-revoke') < 2
    || !str_contains($template, 'name="{$csrfName}" value="{$csrfHash}"')
) {
    throw new RuntimeException('UCP device-session routes or CSRF forms are incomplete.');
}
foreach (['en', 'fr', 'es', 'ro', 'de'] as $locale) {
    $language = require $root . '/modules/ucp/Language/' . $locale . '/Ucp.php';
    foreach ([
        'activeSessions',
        'currentSession',
        'revokeSession',
        'revokeOtherSessions',
        'sessionRevoked',
        'otherSessionsRevoked',
    ] as $key) {
        if (!is_string($language[$key] ?? null) || $language[$key] === '') {
            throw new RuntimeException("Missing {$locale} device-session translation: {$key}");
        }
    }
}

echo 'Account device-session contract passed.' . PHP_EOL;
