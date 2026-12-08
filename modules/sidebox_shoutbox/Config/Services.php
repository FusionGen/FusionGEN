<?php

declare(strict_types=1);

namespace Modules\SideboxShoutbox\Config;

use Config\Database;
use Modules\SideboxShoutbox\Infrastructure\ShoutboxRepository;
use Modules\SideboxShoutbox\Infrastructure\ShoutboxSettings;

final class Services
{
    private static ?ShoutboxRepository $shouts = null;
    private static ?ShoutboxSettings $settings = null;

    public static function shouts(bool $getShared = true): ShoutboxRepository
    {
        if ($getShared && self::$shouts !== null) {
            return self::$shouts;
        }

        $repository = new ShoutboxRepository(Database::connect());
        if ($getShared) {
            self::$shouts = $repository;
        }

        return $repository;
    }

    public static function settings(bool $getShared = true): ShoutboxSettings
    {
        if ($getShared && self::$settings !== null) {
            return self::$settings;
        }

        $settings = ShoutboxSettings::load(__DIR__ . DIRECTORY_SEPARATOR . 'Shoutbox.php');
        if ($getShared) {
            self::$settings = $settings;
        }

        return $settings;
    }
}
