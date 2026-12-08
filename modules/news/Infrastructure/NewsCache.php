<?php

declare(strict_types=1);

namespace Modules\News\Infrastructure;

use Closure;
use CodeIgniter\Cache\CacheInterface;
use Throwable;

/** Stores structured News data behind a module-specific cache generation. */
final class NewsCache
{
    private const COLLECTION_GENERATION_KEY = 'news_collection_generation_v1';
    private const KEY_PREFIX = 'news_structured_v1_';

    private int $collectionGeneration;
    private readonly int $ttl;

    public function __construct(
        private readonly CacheInterface $cache,
        int $ttl,
    ) {
        $this->ttl = max(0, min($ttl, 3_600));
        $this->collectionGeneration = 1;
        if ($this->ttl === 0) {
            return;
        }

        $generation = $this->safeGet($this->key(self::COLLECTION_GENERATION_KEY));
        $this->collectionGeneration = is_int($generation) && $generation > 0
            ? $generation
            : random_int(1, PHP_INT_MAX - 1);

        if ($generation !== $this->collectionGeneration) {
            $this->safeSave(
                $this->key(self::COLLECTION_GENERATION_KEY),
                $this->collectionGeneration,
                0,
            );
        }
    }

    public function collection(int $limit, int $offset, Closure $loader): mixed
    {
        return $this->remember(
            'collection_' . $this->collectionGeneration . '_' . $limit . '_' . $offset,
            $loader,
        );
    }

    public function count(Closure $loader): mixed
    {
        return $this->remember(
            'count_' . $this->collectionGeneration,
            $loader,
        );
    }

    public function article(int $articleId, Closure $loader): mixed
    {
        return $this->remember('article_' . $articleId, $loader);
    }

    public function invalidateArticle(int $articleId): void
    {
        if ($articleId <= 0 || $this->ttl === 0) {
            return;
        }

        try {
            $this->cache->delete($this->key('article_' . $articleId));
        } catch (Throwable $exception) {
            $this->reportFailure('delete', $exception);
        }
    }

    public function invalidateCollection(): void
    {
        if ($this->ttl === 0) {
            return;
        }

        try {
            $generation = $this->cache->increment(
                $this->key(self::COLLECTION_GENERATION_KEY),
            );
            if (is_int($generation) && $generation > $this->collectionGeneration) {
                $this->collectionGeneration = $generation;

                return;
            }

            $this->collectionGeneration++;
            $this->cache->save(
                $this->key(self::COLLECTION_GENERATION_KEY),
                $this->collectionGeneration,
                0,
            );
        } catch (Throwable $exception) {
            $this->collectionGeneration++;
            $this->reportFailure('invalidate', $exception);
        }
    }

    private function remember(string $key, Closure $loader): mixed
    {
        if ($this->ttl === 0) {
            return $loader();
        }

        $cached = $this->safeGet($this->key($key));
        if ($cached !== null) {
            return $cached;
        }

        $value = $loader();
        $this->safeSave($this->key($key), $value, $this->ttl);

        return $value;
    }

    private function safeGet(string $key): mixed
    {
        try {
            return $this->cache->get($key);
        } catch (Throwable $exception) {
            $this->reportFailure('read', $exception);

            return null;
        }
    }

    private function safeSave(string $key, mixed $value, int $ttl): void
    {
        try {
            $this->cache->save($key, $value, $ttl);
        } catch (Throwable $exception) {
            $this->reportFailure('write', $exception);
        }
    }

    private function key(string $suffix): string
    {
        return self::KEY_PREFIX . $suffix;
    }

    private function reportFailure(string $operation, Throwable $exception): void
    {
        if (!function_exists('log_message')) {
            return;
        }

        log_message(
            'warning',
            'News cache {operation} failed: {message}',
            [
                'operation' => $operation,
                'message' => $exception->getMessage(),
            ],
        );
    }
}
