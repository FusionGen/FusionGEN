<?php

declare(strict_types=1);

use FusionGen\Authentication\AccountSessionGuard;
use FusionGen\Authentication\AccountSessionVersionStore;
use FusionGen\Identity\IdentityService;
use FusionGen\Identity\Principal;
use Tests\Support\InMemoryIdentitySession;

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/Support/InMemoryIdentitySession.php';

$versions = new class () implements AccountSessionVersionStore {
    /** @var array<string, int> */
    private array $versions = [];

    public function version(int $realmId, int $accountId): int
    {
        return $this->versions[$realmId . ':' . $accountId] ?? 0;
    }

    public function invalidate(int $realmId, int $accountId): bool
    {
        $key = $realmId . ':' . $accountId;
        $this->versions[$key] = ($this->versions[$key] ?? 0) + 1;

        return true;
    }
};
$guard = new AccountSessionGuard($versions, static fn (): int => 7);
$sessionA = new InMemoryIdentitySession();
$sessionB = new InMemoryIdentitySession();
$factory = static fn (): AccountSessionGuard => $guard;
$principal = new Principal(42, 'arthas', 'Arthas', 'en');

(new IdentityService($sessionA, $factory))->signIn($principal);
(new IdentityService($sessionB, $factory))->signIn($principal);
foreach ([$sessionA, $sessionB] as $session) {
    $payload = $session->data['fusiongen.identity'] ?? null;
    if (
        !is_array($payload)
        || ($payload['securityRealmId'] ?? null) !== 7
        || ($payload['securityVersion'] ?? null) !== 0
    ) {
        throw new RuntimeException('Login did not bind the realm security generation.');
    }
}

if (!$guard->invalidate(42)) {
    throw new RuntimeException('Account session invalidation failed.');
}
if (
    (new IdentityService($sessionA, $factory))->current() !== null
    || (new IdentityService($sessionB, $factory))->current() !== null
) {
    throw new RuntimeException('An invalidation must revoke every existing account session.');
}

$freshSession = new InMemoryIdentitySession();
$freshIdentity = new IdentityService($freshSession, $factory);
$freshIdentity->signIn($principal);
if (
    $freshIdentity->current()?->accountId !== 42
    || ($freshSession->data['fusiongen.identity']['securityVersion'] ?? null) !== 1
) {
    throw new RuntimeException('A fresh login must bind the new security generation.');
}

$resumedSession = new InMemoryIdentitySession();
$resumedIdentity = new IdentityService($resumedSession, $factory);
if (
    !$resumedIdentity->resume($principal, 7, 1)
    || $resumedIdentity->current()?->accountId !== 42
) {
    throw new RuntimeException('A matching persistent token generation must resume the session.');
}
if ((new IdentityService(new InMemoryIdentitySession(), $factory))->resume($principal, 7, 0)) {
    throw new RuntimeException('A stale persistent token generation must not resume the session.');
}

$wrongRealm = new AccountSessionGuard($versions, static fn (): int => 8);
if ((new IdentityService(
    $freshSession,
    static fn (): AccountSessionGuard => $wrongRealm,
))->current() !== null) {
    throw new RuntimeException('A session must not survive an authentication-realm change.');
}

$root = dirname(__DIR__);
$repository = (string) file_get_contents(
    $root . '/app/FusionGen/Authentication/AccountSessionVersionRepository.php',
);
$credentials = (string) file_get_contents(
    $root . '/app/FusionGen/Authentication/EmulatorAccountCredentials.php',
);
$totp = (string) file_get_contents(
    $root . '/modules/ucp/Controllers/SecurityController.php',
);
$migration = (string) file_get_contents(
    $root . '/app/Database/Migrations/2026-09-01-000001_CreateAccountSecurityVersions.php',
);
$responder = (string) file_get_contents(
    $root . '/app/FusionGen/Authentication/AuthenticationRequiredResponder.php',
);

foreach (['SELECT', 'ON DUPLICATE KEY UPDATE', 'security_version = security_version + 1'] as $expected) {
    if (!str_contains($repository, $expected)) {
        throw new RuntimeException('Session version persistence is incomplete: ' . $expected);
    }
}
if (substr_count($credentials, 'sessions->invalidate($accountId)') < 2) {
    throw new RuntimeException('Password changes and resets must invalidate sessions first.');
}
if (!str_contains($totp, 'invalidateSessions($principal->accountId)')) {
    throw new RuntimeException('TOTP changes must invalidate all account sessions.');
}
foreach (['fg_account_security', "addKey(['realm_id', 'account_id'], true)"] as $expected) {
    if (!str_contains($migration, $expected)) {
        throw new RuntimeException('Account security migration is incomplete: ' . $expected);
    }
}
foreach (["getHeaderLine('X-Requested-With')", 'setStatusCode(401)', "'csrfHash' => csrf_hash()"] as $expected) {
    if (!str_contains($responder, $expected)) {
        throw new RuntimeException('Expired AJAX sessions are not handled safely: ' . $expected);
    }
}

echo 'Account session invalidation contract passed.' . PHP_EOL;
