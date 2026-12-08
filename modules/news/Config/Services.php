<?php

declare(strict_types=1);

namespace Modules\News\Config;

use Modules\News\Infrastructure\NewsArticleRepository;
use Modules\News\Infrastructure\NewsCache;
use Modules\News\Infrastructure\NewsCommentRepository;

final class Services
{
    private static ?NewsArticleRepository $articles = null;
    private static ?NewsCache $cache = null;
    private static ?NewsCommentRepository $comments = null;

    public static function articles(bool $getShared = true): NewsArticleRepository
    {
        if ($getShared && self::$articles !== null) {
            return self::$articles;
        }

        $repository = new NewsArticleRepository(db_connect(), self::cache());
        if ($getShared) {
            self::$articles = $repository;
        }

        return $repository;
    }

    public static function comments(bool $getShared = true): NewsCommentRepository
    {
        if ($getShared && self::$comments !== null) {
            return self::$comments;
        }

        $repository = new NewsCommentRepository(db_connect(), self::cache());
        if ($getShared) {
            self::$comments = $repository;
        }

        return $repository;
    }

    public static function cache(bool $getShared = true): NewsCache
    {
        if ($getShared && self::$cache !== null) {
            return self::$cache;
        }

        /** @var array<string, mixed> $configuration */
        $configuration = require __DIR__ . DIRECTORY_SEPARATOR . 'News.php';
        $seconds = $configuration['cache_seconds'] ?? 300;
        $cache = new NewsCache(
            service('fusionDataCache'),
            is_int($seconds) ? max(0, min($seconds, 3_600)) : 300,
        );
        if ($getShared) {
            self::$cache = $cache;
        }

        return $cache;
    }
}
