<?php

declare(strict_types=1);

namespace Modules\Unstuck\Config;

use Modules\Unstuck\Infrastructure\UnstuckConfiguration;
use Modules\Unstuck\Services\UnstuckRequestGuard;
use Modules\Unstuck\Services\UnstuckService;

final class Services
{
    private static ?UnstuckConfiguration $configuration = null;
    private static ?UnstuckRequestGuard $requests = null;
    private static ?UnstuckService $unstuck = null;

    public static function configuration(bool $getShared = true): UnstuckConfiguration
    {
        if ($getShared && self::$configuration !== null) {
            return self::$configuration;
        }

        /** @var array<string, mixed> $settings */
        $settings = require __DIR__ . DIRECTORY_SEPARATOR . 'Unstuck.php';
        $configuration = new UnstuckConfiguration($settings);
        if ($getShared) {
            self::$configuration = $configuration;
        }

        return $configuration;
    }

    public static function requests(bool $getShared = true): UnstuckRequestGuard
    {
        if ($getShared && self::$requests !== null) {
            return self::$requests;
        }

        $guard = new UnstuckRequestGuard(
            service('session'),
            self::configuration()->requestTtlSeconds,
        );
        if ($getShared) {
            self::$requests = $guard;
        }

        return $guard;
    }

    public static function unstuck(bool $getShared = true): UnstuckService
    {
        if ($getShared && self::$unstuck !== null) {
            return self::$unstuck;
        }

        $service = new UnstuckService(
            db_connect(),
            service('realmRegistry'),
            service('realmCharacterDatabase'),
            service('realmConsoleClient'),
            self::configuration(),
        );
        if ($getShared) {
            self::$unstuck = $service;
        }

        return $service;
    }
}
