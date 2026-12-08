<?php

declare(strict_types=1);

namespace Modules\Gm\Config;

use Config\Authentication;
use Config\Database;
use FusionGen\Emulators\EmulatorRegistry;
use Modules\Gm\Infrastructure\AccountBanRepository;
use Modules\Gm\Infrastructure\GmLogRepository;
use Modules\Gm\Infrastructure\TicketRepository;
use RuntimeException;

final class Services
{
    private static ?AccountBanRepository $bans = null;
    private static ?GmLogRepository $logs = null;
    private static ?TicketRepository $tickets = null;

    public static function bans(bool $getShared = true): AccountBanRepository
    {
        if ($getShared && self::$bans !== null) {
            return self::$bans;
        }
        $realm = service('realmRegistry')->authenticationRealm(config(Authentication::class)->realmId);
        if ($realm === null) {
            throw new RuntimeException('The authentication realm is unavailable.');
        }
        $repository = new AccountBanRepository(
            Database::connect('account'),
            EmulatorRegistry::for($realm->emulator),
        );
        if ($getShared) {
            self::$bans = $repository;
        }

        return $repository;
    }

    public static function logs(bool $getShared = true): GmLogRepository
    {
        if ($getShared && self::$logs !== null) {
            return self::$logs;
        }
        $repository = new GmLogRepository(Database::connect());
        if ($getShared) {
            self::$logs = $repository;
        }

        return $repository;
    }

    public static function tickets(bool $getShared = true): TicketRepository
    {
        if ($getShared && self::$tickets !== null) {
            return self::$tickets;
        }
        $repository = new TicketRepository(service('realmCharacterDatabase'));
        if ($getShared) {
            self::$tickets = $repository;
        }

        return $repository;
    }
}
