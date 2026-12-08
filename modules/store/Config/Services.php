<?php

namespace Modules\Store\Config;

use Config\Database;
use FusionGen\Realms\RealmConsoleClient;
use Modules\Store\Infrastructure\StoreCatalogRepository;
use Modules\Store\Infrastructure\StoreCharacterReader;
use Modules\Store\Infrastructure\StoreOrderRepository;
use Modules\Store\Services\StoreDeliveryService;
use Modules\Store\Services\StoreQueryExecutor;
use Modules\Store\Services\StoreService;

final class Services
{
    public static function storeService(bool $getShared = true): StoreService
    {
        /** @var array<string, mixed> $configuration */
        $configuration = require __DIR__ . DIRECTORY_SEPARATOR . 'Store.php';

        return new StoreService(
            self::catalog(false),
            self::characters(false),
            self::orders(false),
            self::delivery(false),
            service('realmRegistry'),
            service('realmStatusReader'),
            self::console(false),
            $configuration,
        );
    }

    public static function catalog(bool $getShared = true): StoreCatalogRepository
    {
        return new StoreCatalogRepository(db_connect(), service('fusionDataCache'));
    }

    public static function characters(bool $getShared = true): StoreCharacterReader
    {
        return new StoreCharacterReader(
            service('realmCharacterDatabase'),
            service('wowCatalog'),
        );
    }

    public static function orders(bool $getShared = true): StoreOrderRepository
    {
        return new StoreOrderRepository(db_connect());
    }

    public static function console(bool $getShared = true): RealmConsoleClient
    {
        return service('realmConsoleClient');
    }

    public static function queryExecutor(bool $getShared = true): StoreQueryExecutor
    {
        return new StoreQueryExecutor(
            db_connect(),
            Database::connect('account'),
            service('realmCharacterDatabase'),
        );
    }

    public static function delivery(bool $getShared = true): StoreDeliveryService
    {
        /** @var array<string, mixed> $configuration */
        $configuration = require __DIR__ . DIRECTORY_SEPARATOR . 'Store.php';

        return new StoreDeliveryService(
            self::console(false),
            self::queryExecutor(false),
            service('realmRegistry'),
            $configuration,
        );
    }
}
