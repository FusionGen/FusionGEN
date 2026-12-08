<?php

declare(strict_types=1);

namespace Modules\SideboxSpotlight\Config;

use Config\Database;
use Modules\SideboxSpotlight\Infrastructure\SpotlightRepository;

final class Services
{
    private static ?SpotlightRepository $repository = null;

    public static function repository(bool $getShared = true): SpotlightRepository
    {
        if ($getShared && self::$repository !== null) {
            return self::$repository;
        }

        $configuration = require __DIR__ . DIRECTORY_SEPARATOR . 'Spotlight.php';
        $ttl = is_int($configuration['cache_seconds'] ?? null)
            ? max(0, min(3_600, $configuration['cache_seconds']))
            : 300;
        $repository = new SpotlightRepository(
            Database::connect(),
            service('fusionDataCache'),
            $ttl,
        );
        if ($getShared) {
            self::$repository = $repository;
        }

        return $repository;
    }
}
