<?php

namespace Modules\SideboxToppvp\Config;

use Modules\SideboxToppvp\Infrastructure\TopPvpConfiguration;

final class Services
{
    private static ?TopPvpConfiguration $configuration = null;

    public static function configuration(
        bool $getShared = true,
    ): TopPvpConfiguration {
        if ($getShared && self::$configuration !== null) {
            return self::$configuration;
        }

        $configuration = new TopPvpConfiguration(
            service('realmRegistry'),
            __DIR__ . DIRECTORY_SEPARATOR . 'TopPvp.php',
        );
        if ($getShared) {
            self::$configuration = $configuration;
        }

        return $configuration;
    }
}
