<?php

namespace Modules\SideboxDonationGoal\Config;

use Config\Database;
use Modules\SideboxDonationGoal\Infrastructure\MonthlyDonationReader;

final class Services
{
    private static ?MonthlyDonationReader $monthlyDonation = null;

    public static function monthlyDonation(bool $getShared = true): MonthlyDonationReader
    {
        if ($getShared && self::$monthlyDonation !== null) {
            return self::$monthlyDonation;
        }

        $reader = new MonthlyDonationReader(Database::connect(), service('fusionDataCache'));
        if ($getShared) {
            self::$monthlyDonation = $reader;
        }

        return $reader;
    }
}
