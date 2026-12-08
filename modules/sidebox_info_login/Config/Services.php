<?php

declare(strict_types=1);

namespace Modules\SideboxInfoLogin\Config;

use Config\Authentication;
use Config\Database;
use Modules\SideboxInfoLogin\Infrastructure\AccountInfoReader;

final class Services
{
    private static ?AccountInfoReader $accountInfo = null;

    public static function accountInfo(bool $getShared = true): AccountInfoReader
    {
        if ($getShared && self::$accountInfo !== null) {
            return self::$accountInfo;
        }

        $reader = new AccountInfoReader(
            Database::connect(),
            Database::connect('account'),
            service('realmRegistry'),
            config(Authentication::class),
        );
        if ($getShared) {
            self::$accountInfo = $reader;
        }

        return $reader;
    }
}
