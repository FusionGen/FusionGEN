<?php

declare(strict_types=1);

namespace Modules\SideboxTopvoters\Config;

use Config\Database;
use Modules\SideboxTopvoters\Infrastructure\TopVoterConfiguration;
use Modules\SideboxTopvoters\Infrastructure\TopVoterRepository;

final class Services
{
    private static ?TopVoterRepository $repository = null;

    private static ?TopVoterConfiguration $configuration = null;

    public static function repository(bool $getShared = true): TopVoterRepository
    {
        if ($getShared && self::$repository !== null) {
            return self::$repository;
        }

        $configuration = self::configuration();
        $repository = new TopVoterRepository(
            Database::connect(),
            service('fusionDataCache'),
            $configuration->cacheSeconds,
        );
        if ($getShared) {
            self::$repository = $repository;
        }

        return $repository;
    }

    public static function configuration(bool $getShared = true): TopVoterConfiguration
    {
        if ($getShared && self::$configuration !== null) {
            return self::$configuration;
        }

        $configuration = require __DIR__ . DIRECTORY_SEPARATOR . 'Topvoters.php';
        $configuration = is_array($configuration) ? $configuration : [];

        $result = new TopVoterConfiguration(
            self::integer($configuration['limit'] ?? null, 5, 1, 50),
            self::integer($configuration['cache_seconds'] ?? null, 3_600, 0, 86_400),
        );
        if ($getShared) {
            self::$configuration = $result;
        }

        return $result;
    }

    private static function integer(mixed $value, int $default, int $minimum, int $maximum): int
    {
        return is_int($value) ? max($minimum, min($maximum, $value)) : $default;
    }
}
