<?php

namespace Modules\Armory\Config;

use Modules\Armory\Infrastructure\ArmorySearchReader;

final class Services
{
    private static ?ArmorySearchReader $search = null;

    public static function search(bool $getShared = true): ArmorySearchReader
    {
        if ($getShared && self::$search !== null) {
            return self::$search;
        }

        $search = new ArmorySearchReader(
            service('realmCharacterDatabase'),
            service('realmWorldDatabase'),
        );

        if ($getShared) {
            self::$search = $search;
        }

        return $search;
    }
}
