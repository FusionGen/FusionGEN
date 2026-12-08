<?php

namespace Modules\Guild\Config;

use Modules\Guild\Infrastructure\GuildProfileReader;

final class Services
{
    private static ?GuildProfileReader $profileReader = null;

    public static function profileReader(bool $getShared = true): GuildProfileReader
    {
        if ($getShared && self::$profileReader !== null) {
            return self::$profileReader;
        }

        $reader = new GuildProfileReader(service('realmCharacterDatabase'), service('fusionDataCache'));
        if ($getShared) {
            self::$profileReader = $reader;
        }

        return $reader;
    }
}
