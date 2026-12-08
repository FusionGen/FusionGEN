<?php

declare(strict_types=1);

namespace Modules\SideboxTop\Config;

use Modules\SideboxTop\Infrastructure\TopConfiguration;
use Modules\SideboxTop\Infrastructure\TopRankingReader;

final class Services
{
    private static ?TopConfiguration $configuration = null;
    private static ?TopRankingReader $rankings = null;

    public static function configuration(bool $getShared = true): TopConfiguration
    {
        if ($getShared && self::$configuration !== null) {
            return self::$configuration;
        }

        $configuration = new TopConfiguration(
            service('realmRegistry'),
            __DIR__ . DIRECTORY_SEPARATOR . 'Top.php',
        );
        if ($getShared) {
            self::$configuration = $configuration;
        }

        return $configuration;
    }

    public static function rankings(bool $getShared = true): TopRankingReader
    {
        if ($getShared && self::$rankings !== null) {
            return self::$rankings;
        }

        $configuration = self::configuration();
        $rankings = new TopRankingReader(
            service('realmCharacterDatabase'),
            service('fusionDataCache'),
            $configuration->cacheSeconds(),
        );
        if ($getShared) {
            self::$rankings = $rankings;
        }

        return $rankings;
    }
}
