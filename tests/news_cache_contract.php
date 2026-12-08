<?php

declare(strict_types=1);

use CodeIgniter\Cache\CacheInterface;
use Modules\News\Infrastructure\NewsCache;

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../modules/news/Infrastructure/NewsCache.php';

final class NewsCacheMemoryHandler implements CacheInterface
{
    /** @var array<string, mixed> */
    public array $values = [];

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

    public function remember(string $key, int $ttl, Closure $callback): mixed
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
        return array_key_exists($key, $this->values)
            ? ['expire' => null]
            : null;
    }

    public function isSupported(): bool
    {
        return true;
    }
}

$handler = new NewsCacheMemoryHandler();
$cache = new NewsCache($handler, 300);
$collectionLoads = 0;
$collectionLoader = static function () use (&$collectionLoads): array {
    $collectionLoads++;

    return ['rows' => [['id' => 1]], 'authors' => [1 => 'Author']];
};

$firstCollection = $cache->collection(5, 0, $collectionLoader);
$secondCollection = $cache->collection(5, 0, $collectionLoader);
if ($firstCollection !== $secondCollection || $collectionLoads !== 1) {
    throw new RuntimeException('Structured News collections are not cached.');
}

$countLoads = 0;
$countLoader = static function () use (&$countLoads): int {
    $countLoads++;

    return 12;
};
$cache->count($countLoader);
$cache->count($countLoader);
if ($countLoads !== 1) {
    throw new RuntimeException('News article counts are not cached.');
}

$articleLoads = 0;
$articleLoader = static function () use (&$articleLoads): array {
    $articleLoads++;

    return ['found' => true, 'row' => ['id' => 7], 'authors' => []];
};
$cache->article(7, $articleLoader);
$cache->article(7, $articleLoader);
if ($articleLoads !== 1) {
    throw new RuntimeException('Structured single News articles are not cached.');
}

$cache->invalidateArticle(7);
$cache->article(7, $articleLoader);
if ($articleLoads !== 2) {
    throw new RuntimeException('Single News article invalidation failed.');
}

$cache->invalidateCollection();
$cache->collection(5, 0, $collectionLoader);
$cache->count($countLoader);
if ($collectionLoads !== 2 || $countLoads !== 2) {
    throw new RuntimeException('News collection generation invalidation failed.');
}

$disabledLoads = 0;
$disabledHandler = new NewsCacheMemoryHandler();
$disabled = new NewsCache($disabledHandler, 0);
$disabledLoader = static function () use (&$disabledLoads): array {
    $disabledLoads++;

    return [];
};
$disabled->collection(5, 0, $disabledLoader);
$disabled->collection(5, 0, $disabledLoader);
if ($disabledLoads !== 2) {
    throw new RuntimeException('A zero News cache lifetime must disable caching.');
}
if ($disabledHandler->values !== []) {
    throw new RuntimeException('A disabled News cache must not access persistent cache state.');
}

echo 'News cache contract passed.' . PHP_EOL;
