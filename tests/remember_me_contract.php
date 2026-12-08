<?php

declare(strict_types=1);

use Modules\Auth\Infrastructure\RememberMeConfiguration;
use Modules\Auth\Infrastructure\RememberMeTokenCodec;

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../modules/auth/Infrastructure/RememberMeConfiguration.php';
require __DIR__ . '/../modules/auth/Infrastructure/RememberMeTokenCodec.php';

$codec = new RememberMeTokenCodec();
$first = $codec->generate();
$second = $codec->generate();
if ($first['cookie'] === $second['cookie']) {
    throw new RuntimeException('Persistent sign-in tokens must be random.');
}
$decoded = $codec->decode($first['cookie']);
if (
    $decoded === null
    || !hash_equals($first['selectorHash'], $decoded['selectorHash'])
    || !hash_equals($first['validatorHash'], $decoded['validatorHash'])
) {
    throw new RuntimeException('Persistent sign-in token encoding is not lossless.');
}
foreach (['', 'abc', 'abc.def', str_repeat('a', 129), $first['cookie'] . '.extra'] as $invalid) {
    if ($codec->decode($invalid) !== null) {
        throw new RuntimeException('Malformed persistent sign-in cookie was accepted.');
    }
}

$configuration = RememberMeConfiguration::fromArray([]);
if (
    !$configuration->enabled
    || $configuration->cookieName !== 'fusiongen_remember'
    || $configuration->lifetime !== 2_592_000
    || $configuration->maximumTokens !== 10
) {
    throw new RuntimeException('Safe persistent sign-in defaults changed unexpectedly.');
}

$root = dirname(__DIR__);
$service = (string) file_get_contents(
    $root . '/modules/auth/Infrastructure/RememberMeService.php',
);
$repository = (string) file_get_contents(
    $root . '/modules/auth/Infrastructure/RememberTokenRepository.php',
);
$filter = (string) file_get_contents(
    $root . '/app/Filters/RememberMeFilter.php',
);
$filters = (string) file_get_contents($root . '/app/Config/Filters.php');
$controller = (string) file_get_contents(
    $root . '/modules/auth/Controllers/AuthController.php',
);
$login = (string) file_get_contents(
    $root . '/app/FusionGen/Authentication/LoginService.php',
);
$migration = (string) file_get_contents(
    $root . '/app/Database/Migrations/2026-09-05-000002_CreateRememberTokens.php',
);
$installer = (string) file_get_contents($root . '/install/SQL/database.sql');

foreach ([
    'hash_equals($token->validatorHash',
    'revokeAccount($token->realmId, $token->accountId)',
    '$this->tokens->rotate(',
    '$this->login->beginRememberedTotp(',
    '$this->identity->resume(',
    "'httponly' => true",
    "'samesite' => 'Lax'",
] as $expected) {
    if (!str_contains($service, $expected)) {
        throw new RuntimeException('Remember-me hardening is incomplete: ' . $expected);
    }
}
foreach (['select(\'*\')', 'transBegin()', 'affectedRows() !== 1', 'purgeExpired'] as $expected) {
    if (!str_contains($repository, $expected)) {
        throw new RuntimeException('Remember-token persistence is incomplete: ' . $expected);
    }
}
if (
    !str_contains($filter, "module_service('auth', 'rememberMe')->restore")
    || !str_contains($filter, 'hasPendingTotp()')
    || !str_contains($filter, 'setStatusCode(403)')
    || strpos($filters, "'rememberme',") > strpos($filters, "'locale',")
) {
    throw new RuntimeException('Persistent authentication must run before locale and authorization.');
}
$pendingTotp = strpos($filter, 'if ($login->hasPendingTotp())');
$cookieLookup = strpos($filter, '$cookie = $request->getCookie($cookieName);');
if ($pendingTotp === false || $cookieLookup === false || $pendingTotp > $cookieLookup) {
    throw new RuntimeException('A pending TOTP challenge must gate requests even without a remember-me cookie.');
}
foreach (['rememberRequested()', 'applyRememberPreference', "'remember' => 'required|in_list[0,1]'"] as $expected) {
    if (!str_contains($controller . $login, $expected)) {
        throw new RuntimeException('Login integration is incomplete: ' . $expected);
    }
}
foreach (['fg_remember_tokens', 'selector_hash', 'validator_hash', 'security_version'] as $expected) {
    if (!str_contains($migration, $expected) || !str_contains($installer, $expected)) {
        throw new RuntimeException('Remember-token schema is incomplete: ' . $expected);
    }
}
foreach (['en', 'fr', 'es', 'ro', 'de'] as $locale) {
    $language = (string) file_get_contents(
        $root . '/modules/auth/Language/' . $locale . '/Auth.php',
    );
    if (!str_contains($language, "\$lang['rememberMe']")) {
        throw new RuntimeException('Remember-me translation is missing for ' . $locale . '.');
    }
}

echo 'Remember-me contract passed.' . PHP_EOL;
