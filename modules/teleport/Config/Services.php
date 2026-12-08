<?php

namespace Modules\Teleport\Config;

use Config\Database;
use Modules\Teleport\Infrastructure\TeleportLocationRepository;
use Modules\Teleport\Services\TeleportRequestGuard;
use Modules\Teleport\Services\TeleportService;

final class Services
{
    private static ?TeleportLocationRepository $locations = null;
    private static ?TeleportRequestGuard $requests = null;
    private static ?TeleportService $teleport = null;

    public static function locations(bool $getShared = true): TeleportLocationRepository
    {
        if ($getShared && self::$locations !== null) {
            return self::$locations;
        }
        $repository = new TeleportLocationRepository(
            Database::connect(),
            service('fusionDataCache'),
        );
        if ($getShared) {
            self::$locations = $repository;
        }

        return $repository;
    }

    public static function requests(bool $getShared = true): TeleportRequestGuard
    {
        if ($getShared && self::$requests !== null) {
            return self::$requests;
        }
        $settings = self::settings();
        $guard = new TeleportRequestGuard(service('session'), max(60, min(3600, (int) $settings['request_ttl_seconds'])));
        if ($getShared) {
            self::$requests = $guard;
        }

        return $guard;
    }

    public static function teleport(bool $getShared = true): TeleportService
    {
        if ($getShared && self::$teleport !== null) {
            return self::$teleport;
        }
        $settings = self::settings();
        $service = new TeleportService(
            Database::connect(),
            service('realmRegistry'),
            service('realmCharacterDatabase'),
            max(0, min(2_000_000_000, (int) ($settings['max_vp_cost'] ?? 2_000_000_000))),
            max(0, min(2_000_000_000, (int) ($settings['max_dp_cost'] ?? 2_000_000_000))),
            max(0, min(429_496, (int) ($settings['max_gold_cost'] ?? 429_496))),
        );
        if ($getShared) {
            self::$teleport = $service;
        }

        return $service;
    }

    /** @return array<string, mixed> */
    private static function settings(): array
    {
        $settings = require __DIR__ . DIRECTORY_SEPARATOR . 'Settings.php';

        return is_array($settings) ? $settings : [];
    }
}
