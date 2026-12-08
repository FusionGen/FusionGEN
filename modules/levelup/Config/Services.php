<?php

declare(strict_types=1);

namespace Modules\Levelup\Config;

use Modules\Levelup\Infrastructure\LevelupConfiguration;
use Modules\Levelup\Services\LevelupRequestGuard;
use Modules\Levelup\Services\LevelupService;

final class Services
{
    private static ?LevelupConfiguration $configuration = null;
    private static ?LevelupRequestGuard $requests = null;
    private static ?LevelupService $levelup = null;

    public static function configuration(bool $getShared = true): LevelupConfiguration
    {
        if ($getShared && self::$configuration !== null) {
            return self::$configuration;
        }

        /** @var array<string, mixed> $settings */
        $settings = require __DIR__ . DIRECTORY_SEPARATOR . 'Levelup.php';
        $configuration = new LevelupConfiguration($settings);
        if ($getShared) {
            self::$configuration = $configuration;
        }

        return $configuration;
    }

    public static function requests(bool $getShared = true): LevelupRequestGuard
    {
        if ($getShared && self::$requests !== null) {
            return self::$requests;
        }
        $guard = new LevelupRequestGuard(
            service('session'),
            self::configuration()->requestTtlSeconds,
        );
        if ($getShared) {
            self::$requests = $guard;
        }

        return $guard;
    }

    public static function levelup(bool $getShared = true): LevelupService
    {
        if ($getShared && self::$levelup !== null) {
            return self::$levelup;
        }
        $service = new LevelupService(
            db_connect(),
            service('realmRegistry'),
            service('realmCharacterDatabase'),
            service('realmConsoleClient'),
            self::configuration(),
        );
        if ($getShared) {
            self::$levelup = $service;
        }

        return $service;
    }
}
