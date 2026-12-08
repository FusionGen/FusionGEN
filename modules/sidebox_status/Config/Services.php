<?php

namespace Modules\SideboxStatus\Config;

use Config\Database;
use Modules\SideboxStatus\Infrastructure\RealmPopulationReader;
use Modules\SideboxStatus\Infrastructure\RealmUptimeReader;
use Modules\SideboxStatus\Infrastructure\StatusPresenter;
use Modules\SideboxStatus\Infrastructure\StatusView;

final class Services
{
    private static ?StatusPresenter $presenter = null;
    private static ?StatusView $view = null;

    public static function presenter(bool $getShared = true): StatusPresenter
    {
        if ($getShared && self::$presenter !== null) {
            return self::$presenter;
        }

        $presenter = new StatusPresenter(
            service('realmRegistry'),
            new RealmPopulationReader(
                Database::connect(),
                service('realmCharacterDatabase'),
                service('realmStatusReader'),
                service('fusionDataCache'),
            ),
            new RealmUptimeReader(Database::connect('account'), service('fusionDataCache')),
        );
        if ($getShared) {
            self::$presenter = $presenter;
        }

        return $presenter;
    }

    public static function view(bool $getShared = true): StatusView
    {
        if ($getShared && self::$view !== null) {
            return self::$view;
        }

        $view = new StatusView(self::presenter(), service('smartyRenderer'));
        if ($getShared) {
            self::$view = $view;
        }

        return $view;
    }
}
