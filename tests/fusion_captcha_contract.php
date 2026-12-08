<?php

declare(strict_types=1);

use CodeIgniter\Cache\CacheInterface;
use CodeIgniter\Session\SessionInterface;
use Config\Site;
use FusionGen\Captcha\FusionCaptchaChallenge;
use FusionGen\Captcha\FusionCaptchaRateLimitException;

require __DIR__ . '/../vendor/autoload.php';
if (!defined('APPPATH')) {
    define('APPPATH', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR);
}
require_once APPPATH . 'Config' . DIRECTORY_SEPARATOR . 'Site.php';

final class FusionCaptchaSessionStub implements SessionInterface
{
    /** @var array<string, mixed> */
    private array $values = [];

    public function regenerate(bool $destroy = false): void
    {
    }

    public function destroy(): void
    {
        $this->values = [];
    }

    public function set($data, $value = null): void
    {
        if (is_array($data)) {
            $this->values = $data + $this->values;

            return;
        }
        $this->values[$data] = $value;
    }

    public function get(?string $key = null): mixed
    {
        return $key === null ? $this->values : ($this->values[$key] ?? null);
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->values);
    }

    public function remove($key): void
    {
        foreach ((array) $key as $name) {
            unset($this->values[$name]);
        }
    }

    public function setFlashdata($data, $value = null): void
    {
        $this->set($data, $value);
    }

    public function getFlashdata(?string $key = null): mixed
    {
        return $this->get($key);
    }

    public function keepFlashdata($key): void
    {
    }

    public function markAsFlashdata($key): bool
    {
        return true;
    }

    public function unmarkFlashdata($key): void
    {
    }

    public function getFlashKeys(): array
    {
        return [];
    }

    public function setTempdata($data, $value = null, int $ttl = 300): void
    {
        $this->set($data, $value);
    }

    public function getTempdata(?string $key = null): mixed
    {
        return $this->get($key);
    }

    public function removeTempdata(string $key): void
    {
        $this->remove($key);
    }

    public function markAsTempdata($key, int $ttl = 300): bool
    {
        return true;
    }

    public function unmarkTempdata($key): void
    {
    }

    public function getTempKeys(): array
    {
        return [];
    }
}

final class FusionCaptchaCacheStub implements CacheInterface
{
    /** @var array<string, mixed> */
    private array $values = [];

    public function initialize(): void
    {
    }

    public function get(string $key): mixed
    {
        return $this->values[$key] ?? null;
    }

    public function save(string $key, mixed $value, int $ttl = 60): bool
    {
        $this->values[$key] = $value;

        return true;
    }

    public function remember(string $key, int $ttl, \Closure $callback): mixed
    {
        return $this->values[$key] ??= $callback();
    }

    public function delete(string $key): bool
    {
        unset($this->values[$key]);

        return true;
    }

    public function deleteMatching(string $pattern): int
    {
        return 0;
    }

    public function increment(string $key, int $offset = 1): bool|int
    {
        $this->values[$key] = (int) ($this->values[$key] ?? 0) + $offset;

        return $this->values[$key];
    }

    public function decrement(string $key, int $offset = 1): bool|int
    {
        return $this->increment($key, -$offset);
    }

    public function clean(): bool
    {
        $this->values = [];

        return true;
    }

    public function getCacheInfo(): array|false|object|null
    {
        return [];
    }

    public function getMetaData(string $key): ?array
    {
        return isset($this->values[$key]) ? ['expire' => null] : null;
    }

    public function isSupported(): bool
    {
        return true;
    }
}

/** @var Site $site */
$site = (new ReflectionClass(Site::class))->newInstanceWithoutConstructor();
$site->fusionCaptchaDifficulty = 12;
$captcha = new FusionCaptchaChallenge(
    new FusionCaptchaSessionStub(),
    new FusionCaptchaCacheStub(),
    $site,
    random_bytes(32),
);
$challenge = $captcha->issue('login', '127.0.0.1', 'Contract Browser');
if ($challenge === null) {
    throw new RuntimeException('FusionCaptcha did not issue a challenge.');
}

$nonce = null;
for ($candidate = 0; $candidate < 1_000_000; ++$candidate) {
    $digest = hash(
        'sha256',
        $challenge['id'] . ':login:' . $challenge['salt'] . ':' . $candidate,
        true,
    );
    if (ord($digest[0]) === 0 && (ord($digest[1]) >> 4) === 0) {
        $nonce = (string) $candidate;
        break;
    }
}
if ($nonce === null) {
    throw new RuntimeException('The contract test could not solve the challenge.');
}

$token = $captcha->redeem(
    $challenge['id'],
    $nonce,
    'login',
    '127.0.0.1',
    'Contract Browser',
);
if ($token === null) {
    throw new RuntimeException('FusionCaptcha rejected a valid proof of work.');
}
if (!$captcha->verify($token, 'login', '127.0.0.1', 'Contract Browser')) {
    throw new RuntimeException('FusionCaptcha rejected its redeemed token.');
}
if ($captcha->verify($token, 'login', '127.0.0.1', 'Contract Browser')) {
    throw new RuntimeException('FusionCaptcha accepted a replayed token.');
}

$wrongBinding = $captcha->issue('register', '127.0.0.1', 'Contract Browser');
if ($wrongBinding === null) {
    throw new RuntimeException('FusionCaptcha did not issue the second challenge.');
}
if ($captcha->redeem(
    $wrongBinding['id'],
    '0',
    'register',
    '127.0.0.2',
    'Contract Browser',
) !== null) {
    throw new RuntimeException('FusionCaptcha accepted a challenge from another binding.');
}

/** @var Site $rateSite */
$rateSite = (new ReflectionClass(Site::class))->newInstanceWithoutConstructor();
$rateSite->fusionCaptchaDifficulty = 12;
$rateSite->fusionCaptchaChallengesPerMinute = 1;
$rateCaptcha = new FusionCaptchaChallenge(
    new FusionCaptchaSessionStub(),
    new FusionCaptchaCacheStub(),
    $rateSite,
    random_bytes(32),
);
$rateCaptcha->issue('login', '127.0.0.1', 'Contract Browser');
try {
    $rateCaptcha->issue('login', '127.0.0.1', 'Contract Browser');
    throw new RuntimeException('FusionCaptcha did not enforce its challenge rate limit.');
} catch (FusionCaptchaRateLimitException) {
}

// Challenge and token state must survive a disabled application data cache.
$uncachedSite = (new ReflectionClass(Site::class))->newInstanceWithoutConstructor();
$uncachedSite->fusionCaptchaDifficulty = 8;
$dummyCache = (new ReflectionClass(\CodeIgniter\Cache\Handlers\DummyHandler::class))->newInstanceWithoutConstructor();
$uncachedSecret = random_bytes(32);
$uncachedBrowsers = [];
foreach (['Browser A', 'Browser B'] as $browserAgent) {
    $browser = new FusionCaptchaChallenge(new FusionCaptchaSessionStub(), $dummyCache, $uncachedSite, $uncachedSecret);
    $issued = $browser->issue('login', '127.0.0.3', $browserAgent);
    if ($issued === null) {
        throw new RuntimeException('Disabled data cache prevented a CAPTCHA challenge.');
    }
    $uncachedBrowsers[] = [$browser, $issued, $browserAgent];
}
if ($uncachedBrowsers[0][1]['id'] === $uncachedBrowsers[1][1]['id']) {
    throw new RuntimeException('Browsers sharing an IP must not reuse a UA-bound challenge.');
}
foreach ($uncachedBrowsers as [$browser, $issued, $browserAgent]) {
    $solved = null;
    for ($candidate = 0; $candidate < 100_000; ++$candidate) {
        if (ord(hash('sha256', $issued['id'] . ':login:' . $issued['salt'] . ':' . $candidate, true)[0]) === 0) {
            $solved = (string) $candidate;
            break;
        }
    }
    if ($solved === null) {
        throw new RuntimeException('Could not solve the uncached test challenge.');
    }
    $redeemed = $browser->redeem($issued['id'], $solved, 'login', '127.0.0.3', $browserAgent);
    if ($redeemed === null || !$browser->verify($redeemed, 'login', '127.0.0.3', $browserAgent)) {
        throw new RuntimeException('CAPTCHA verification must work without a data cache for each browser behind one IP.');
    }
    if ($browser->verify($redeemed, 'login', '127.0.0.3', $browserAgent)) {
        throw new RuntimeException('Uncached CAPTCHA tokens must remain one-time.');
    }
}

echo 'FusionCaptcha contract passed.' . PHP_EOL;
