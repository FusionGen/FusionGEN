<?php

namespace Modules\SideboxLanguagePicker\Config;

use Config\Database;
use Modules\SideboxLanguagePicker\Infrastructure\LocalePreferenceWriter;

final class Services
{
    private static ?LocalePreferenceWriter $preferences = null;

    public static function preferences(bool $getShared = true): LocalePreferenceWriter
    {
        if ($getShared && self::$preferences !== null) {
            return self::$preferences;
        }

        $preferences = new LocalePreferenceWriter(
            Database::connect(),
            service('identity'),
            service('session'),
        );
        if ($getShared) {
            self::$preferences = $preferences;
        }

        return $preferences;
    }
}
