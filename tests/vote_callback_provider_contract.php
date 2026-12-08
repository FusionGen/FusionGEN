<?php

declare(strict_types=1);

use CodeIgniter\Cache\CacheInterface;
use Modules\Vote\Infrastructure\CallbackRegistry;

require __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../modules/vote/Infrastructure/CallbackProvider.php';
require_once __DIR__ . '/../modules/vote/Infrastructure/CallbackRegistry.php';

final class VoteCallbackMemoryCache implements CacheInterface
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
        if (!array_key_exists($key, $this->values)) {
            $this->values[$key] = $callback();
        }

        return $this->values[$key];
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
        return $this->values;
    }

    public function getMetaData(string $key): ?array
    {
        return array_key_exists($key, $this->values) ? ['expire' => null] : null;
    }

    public function isSupported(): bool
    {
        return true;
    }
}

$definitions = require __DIR__ . '/../modules/vote/Config/Callbacks.php';
if (array_keys($definitions) !== ['xtremetop100', 'topg', 'topserver', 'top100arena']) {
    throw new RuntimeException('Vote callbacks must contain only the four currently supported providers.');
}

$resolvedHosts = [];
$registry = new CallbackRegistry(
    $definitions,
    new VoteCallbackMemoryCache(),
    static function (string $host) use (&$resolvedHosts): array {
        $resolvedHosts[] = $host;

        return ['93.184.216.34', '2606:4700:4700::1111', '127.0.0.1'];
    },
);

$topserver = $registry->bySlug('topserver');
if (
    $topserver === null
    || $topserver->callbackHost !== 'callback.topserver.live'
    || $topserver->method !== 'POST'
    || $topserver->accountSource !== 'query'
    || $topserver->accountParameter !== 'reward'
) {
    throw new RuntimeException('TopServer.Live callback metadata does not match its current callback contract.');
}
if (
    $topserver->voteUrl('https://topserver.live/server/example?locale=en', 42)
    !== 'https://topserver.live/server/example/42?locale=en'
) {
    throw new RuntimeException('TopServer.Live reward path generation is invalid.');
}
if (
    !$registry->sourceAllowed($topserver, '93.184.216.34')
    || !$registry->sourceAllowed($topserver, '2606:4700:4700::1111')
    || $registry->sourceAllowed($topserver, '127.0.0.1')
) {
    throw new RuntimeException('Vote callback source validation must allow resolved public IPv4/IPv6 only.');
}
if ($resolvedHosts !== ['callback.topserver.live']) {
    throw new RuntimeException('Vote callback DNS results must be cached per provider host.');
}

$xtreme = $registry->bySlug('xtremetop100');
if (
    $xtreme === null
    || $xtreme->accountParameter !== 'custom'
    || $xtreme->voteUrl('https://xtremetop100.com/in.php?site=123#vote', 42)
        !== 'https://xtremetop100.com/in.php?site=123&postback=42#vote'
) {
    throw new RuntimeException('XtremeTop100 must use its current postback/custom API contract.');
}

$top100arena = $registry->bySlug('top100arena');
if (
    $top100arena === null
    || $top100arena->method !== 'POST'
    || $top100arena->accountSource !== 'body'
    || $top100arena->voteUrl('https://www.top100arena.com/server/123', 42)
        !== 'https://www.top100arena.com/server/123?incentive=42'
) {
    throw new RuntimeException('Top100Arena callback or incentive URL contract is invalid.');
}

$topg = $registry->bySlug('topg');
if (
    $topg === null
    || $topg->voteUrl('https://topg.org/wow-private-servers/server-123', 42)
        !== 'https://topg.org/wow-private-servers/server-123-42'
) {
    throw new RuntimeException('TopG vote URL contract is invalid.');
}

echo 'Vote callback provider contract passed.' . PHP_EOL;
