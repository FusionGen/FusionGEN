<?php

declare(strict_types=1);

use FusionGen\Identity\IdentityService;
use FusionGen\Identity\Principal;
use Tests\Support\InMemoryIdentitySession;

require __DIR__ . '/../app/FusionGen/Identity/IdentitySession.php';
require __DIR__ . '/../app/FusionGen/Identity/Principal.php';
require __DIR__ . '/../app/FusionGen/Identity/IdentityService.php';
require __DIR__ . '/Support/InMemoryIdentitySession.php';

$session = new InMemoryIdentitySession();
$identity = new IdentityService($session);
if ($identity->current() !== null) {
    throw new RuntimeException('A new identity session must be anonymous.');
}

$identity->signIn(new Principal(42, 'arthas', 'Arthas', 'en'));
$principal = $identity->current();
if ($principal === null || $principal->accountId !== 42 || $session->regenerations !== 1) {
    throw new RuntimeException('Sign-in must regenerate the session and retain a minimal principal.');
}
if (array_key_exists('password', $session->data['fusiongen.identity']) || array_key_exists('email', $session->data['fusiongen.identity'])) {
    throw new RuntimeException('Credential material must never be stored in the identity session.');
}
if (
    ($session->data['fusiongen.identity']['securityRealmId'] ?? null) !== 0
    || ($session->data['fusiongen.identity']['securityVersion'] ?? null) !== 0
) {
    throw new RuntimeException('Standalone identity sessions must retain security metadata.');
}

$session->data['fusiongen.identity'] = ['accountId' => '42', 'username' => 'arthas', 'nickname' => 'Arthas', 'locale' => 'en'];
if ($identity->current() !== null || isset($session->data['fusiongen.identity'])) {
    throw new RuntimeException('Malformed identity session data must be discarded.');
}

$identity->signOut();
if ($session->regenerations !== 3) {
    throw new RuntimeException('Sign-out must regenerate and destroy the current session ID.');
}

echo "Identity service contract passed.\n";
