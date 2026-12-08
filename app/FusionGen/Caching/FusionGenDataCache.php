<?php

declare(strict_types=1);

namespace FusionGen\Caching;

use Closure;
use CodeIgniter\Cache\CacheInterface;

/**
 * Optional CMS data cache isolated from framework and operational cache entries.
 *
 * Disabling this cache never disables callbacks, schedulers, rate limits,
 * sessions, Smarty compilation or other framework state.
 */
final class FusionGenDataCache implements CacheInterface
{
    private const GENERATION_KEY = 'fusiongen_data_cache_generation';

    private int $generation;

    public function __construct(
        private readonly CacheInterface $cache,
        private readonly bool $enabled,
    ) {
        $generation = $this->cache->get(self::GENERATION_KEY);
        $this->generation = is_int($generation) && $generation > 0 ? $generation : 1;

        if ($generation !== $this->generation) {
            $this->cache->save(self::GENERATION_KEY, $this->generation, 0);
        }
    }

    public function initialize(): void
    {
        $this->cache->initialize();
    }

    public function get(string $key): mixed
    {
        return $this->enabled ? $this->cache->get($this->key($key)) : null;
    }

    public function save(string $key, mixed $value, int $ttl = 60): bool
    {
        return !$this->enabled || $this->cache->save($this->key($key), $value, $ttl);
    }

    public function remember(string $key, int $ttl, Closure $callback): mixed
    {
        if (!$this->enabled) {
            return $callback();
        }

        return $this->cache->remember($this->key($key), $ttl, $callback);
    }

    public function delete(string $key): bool
    {
        return $this->cache->delete($this->key($key));
    }

    public function deleteMatching(string $pattern): int
    {
        if ($pattern === '*') {
            $this->clean();
        }

        return 0;
    }

    public function increment(string $key, int $offset = 1): bool|int
    {
        return $this->enabled ? $this->cache->increment($this->key($key), $offset) : false;
    }

    public function decrement(string $key, int $offset = 1): bool|int
    {
        return $this->enabled ? $this->cache->decrement($this->key($key), $offset) : false;
    }

    /** Invalidates this namespace without deleting framework or operational cache entries. */
    public function clean(): bool
    {
        $generation = $this->cache->increment(self::GENERATION_KEY);
        if (is_int($generation) && $generation > $this->generation) {
            $this->generation = $generation;

            return true;
        }

        $this->generation++;

        return $this->cache->save(self::GENERATION_KEY, $this->generation, 0);
    }

    public function getCacheInfo(): array|false|object|null
    {
        return null;
    }

    public function getMetaData(string $key): ?array
    {
        return $this->enabled ? $this->cache->getMetaData($this->key($key)) : null;
    }

    public function isSupported(): bool
    {
        return $this->cache->isSupported();
    }

    private function key(string $key): string
    {
        return 'fusiongen_data_' . $this->generation . '_' . hash('sha256', $key);
    }
}
