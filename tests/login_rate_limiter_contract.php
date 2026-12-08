<?php

declare(strict_types=1);

use FusionGen\Authentication\LoginAttempt;
use FusionGen\Authentication\LoginAttemptStore;
use FusionGen\Authentication\LoginRateLimiter;

require __DIR__ . '/../app/FusionGen/Authentication/LoginAttempt.php';
require __DIR__ . '/../app/FusionGen/Authentication/LoginAttemptStore.php';
require __DIR__ . '/../app/FusionGen/Authentication/AtomicLoginAttemptStore.php';
require __DIR__ . '/../app/FusionGen/Authentication/LoginRateLimiter.php';

$store = new class () implements LoginAttemptStore {
    /** @var array<string, LoginAttempt> */
    public array $records = [];

    public function find(string $ipHash): ?LoginAttempt
    {
        return $this->records[$ipHash] ?? null;
    }

    public function save(string $ipHash, LoginAttempt $attempt): void
    {
        $this->records[$ipHash] = $attempt;
    }

    public function remove(string $ipHash): void
    {
        unset($this->records[$ipHash]);
    }
};
$now = 1_000;
$limiter = new LoginRateLimiter($store, 'test-secret', 2, 60, static function () use (&$now): int {
    return $now;
});

$limiter->recordFailure('192.0.2.1');
if ($limiter->secondsBlocked('192.0.2.1') !== 0) {
    throw new RuntimeException('The first failed login should not yet block the address.');
}

$limiter->recordFailure('192.0.2.1');
if ($limiter->secondsBlocked('192.0.2.1') !== 60) {
    throw new RuntimeException('The threshold must block future authentication attempts.');
}

$now += 61;
if ($limiter->secondsBlocked('192.0.2.1') !== 0) {
    throw new RuntimeException('Login blocks must expire.');
}
$limiter->recordFailure('192.0.2.1');
if ($limiter->secondsBlocked('192.0.2.1') !== 0) {
    throw new RuntimeException('An expired block must begin a fresh failure window.');
}

$repository = (string) file_get_contents(__DIR__ . '/../app/FusionGen/Authentication/LoginAttemptRepository.php');
foreach (['AtomicLoginAttemptStore', 'ON DUPLICATE KEY UPDATE', 'attempts = IF('] as $expected) {
    if (!str_contains($repository, $expected)) {
        throw new RuntimeException('Production login failure updates must be atomic: ' . $expected);
    }
}
$fusionConfig = (string) file_get_contents(__DIR__ . '/../app/Config/FusionGen.php');
$environmentExample = (string) file_get_contents(__DIR__ . '/../.env.example');
foreach (['config(Encryption::class)', 'hash_hkdf(', 'fusiongen-login-rate-limit'] as $expected) {
    if (!str_contains($fusionConfig, $expected)) {
        throw new RuntimeException('The installer key must derive the login HMAC secret: ' . $expected);
    }
}
if (str_contains($environmentExample, 'FUSIONGEN_LOGIN_RATE_LIMIT_SECRET')) {
    throw new RuntimeException('The login HMAC secret must not require manual .env configuration.');
}

$limiter->clear('192.0.2.1');
if ($store->records !== []) {
    throw new RuntimeException('Successful logins must clear the persistent attempt record.');
}

echo "Login rate limiter contract passed.\n";
