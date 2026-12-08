<?php

namespace Modules\SideboxOnlinePlayersExtended\Config;

use Config\Database;
use Modules\SideboxOnlinePlayersExtended\Infrastructure\ExtendedStatusPresenter;
use Modules\SideboxOnlinePlayersExtended\Infrastructure\ExtendedStatusView;
use Modules\SideboxOnlinePlayersExtended\Infrastructure\RealmPopulationReader;

final class Services
{
    private static ?ExtendedStatusPresenter $presenter = null;
    private static ?ExtendedStatusView $view = null;

    public static function presenter(bool $getShared = true): ExtendedStatusPresenter
    {
        if ($getShared && self::$presenter !== null) {
            return self::$presenter;
        }

        $presenter = new ExtendedStatusPresenter(
            service('realmRegistry'),
            new RealmPopulationReader(
                service('realmCharacterDatabase'),
                Database::connect('account'),
                service('realmStatusReader'),
                service('fusionDataCache'),
            ),
        );
        if ($getShared) {
            self::$presenter = $presenter;
        }

        return $presenter;
    }

    public static function view(bool $getShared = true): ExtendedStatusView
    {
        if ($getShared && self::$view !== null) {
            return self::$view;
        }

        $view = new ExtendedStatusView(self::presenter(), service('smartyRenderer'));
        if ($getShared) {
            self::$view = $view;
        }

        return $view;
    }
}
