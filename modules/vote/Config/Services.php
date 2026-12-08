<?php

namespace Modules\Vote\Config;

use Config\Database;
use Config\Encryption;
use Modules\Vote\Infrastructure\CallbackRegistry;
use Modules\Vote\Infrastructure\VoteConfiguration;
use Modules\Vote\Infrastructure\VoteRepository;

final class Services
{
    private static ?VoteConfiguration $configuration = null;
    private static ?CallbackRegistry $callbacks = null;
    private static ?VoteRepository $votes = null;

    public static function configuration(bool $getShared = true): VoteConfiguration
    {
        if ($getShared && self::$configuration !== null) {
            return self::$configuration;
        }
        /** @var array<string, mixed> $values */
        $values = require __DIR__ . DIRECTORY_SEPARATOR . 'Settings.php';
        $configuration = new VoteConfiguration($values);
        if ($getShared) {
            self::$configuration = $configuration;
        }

        return $configuration;
    }

    public static function callbacks(bool $getShared = true): CallbackRegistry
    {
        if ($getShared && self::$callbacks !== null) {
            return self::$callbacks;
        }
        /** @var array<string, mixed> $values */
        $values = require __DIR__ . DIRECTORY_SEPARATOR . 'Callbacks.php';
        $callbacks = new CallbackRegistry(
            $values,
            service('cache'),
            secretKey: config(Encryption::class)->key,
        );
        if ($getShared) {
            self::$callbacks = $callbacks;
        }

        return $callbacks;
    }

    public static function votes(bool $getShared = true): VoteRepository
    {
        if ($getShared && self::$votes !== null) {
            return self::$votes;
        }
        $votes = new VoteRepository(
            Database::connect(),
            self::configuration(),
            service('cache'),
        );
        if ($getShared) {
            self::$votes = $votes;
        }

        return $votes;
    }
}
