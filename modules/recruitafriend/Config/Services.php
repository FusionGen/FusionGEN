<?php

declare(strict_types=1);

namespace Modules\Recruitafriend\Config;

use Config\Database;
use Modules\Recruitafriend\Infrastructure\ReferralRepository;

final class Services
{
    private static ?ReferralRepository $referrals = null;

    public static function referrals(bool $getShared = true): ReferralRepository
    {
        if ($getShared && self::$referrals !== null) {
            return self::$referrals;
        }

        $repository = new ReferralRepository(
            Database::connect(),
            Database::connect('account'),
            service('realmRegistry'),
        );
        if ($getShared) {
            self::$referrals = $repository;
        }

        return $repository;
    }
}
