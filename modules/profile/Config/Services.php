<?php

namespace Modules\Profile\Config;

use Config\Database;
use Modules\Profile\Infrastructure\AccountProfileReader;

final class Services
{
    private static ?AccountProfileReader $reader = null;

    public static function reader(bool $getShared = true): AccountProfileReader
    {
        if ($getShared && self::$reader !== null) {
            return self::$reader;
        }

        $reader = new AccountProfileReader(
            Database::connect(),
            Database::connect('account'),
            service('realmRegistry'),
            service('realmCharacterDatabase'),
            service('fusionDataCache'),
        );
        if ($getShared) {
            self::$reader = $reader;
        }

        return $reader;
    }
}
