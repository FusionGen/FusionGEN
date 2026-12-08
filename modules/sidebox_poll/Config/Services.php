<?php

declare(strict_types=1);

namespace Modules\SideboxPoll\Config;

use Config\Database;
use Modules\SideboxPoll\Infrastructure\PollRepository;

final class Services
{
    private static ?PollRepository $polls = null;

    public static function polls(bool $getShared = true): PollRepository
    {
        if ($getShared && self::$polls !== null) {
            return self::$polls;
        }

        $repository = new PollRepository(Database::connect(), service('fusionDataCache'));
        if ($getShared) {
            self::$polls = $repository;
        }

        return $repository;
    }
}
