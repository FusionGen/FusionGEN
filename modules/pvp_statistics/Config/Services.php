<?php

namespace Modules\PvpStatistics\Config;

use Modules\PvpStatistics\Infrastructure\PvpStatisticsRepository;

final class Services
{
    private static ?PvpStatisticsRepository $statistics = null;

    public static function statistics(bool $getShared = true): PvpStatisticsRepository
    {
        if ($getShared && self::$statistics !== null) {
            return self::$statistics;
        }

        $repository = new PvpStatisticsRepository(
            service('realmCharacterDatabase'),
            service('fusionDataCache'),
        );
        if ($getShared) {
            self::$statistics = $repository;
        }

        return $repository;
    }
}
