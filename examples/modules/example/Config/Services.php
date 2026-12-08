<?php

declare(strict_types=1);

namespace Modules\Example\Config;

use Modules\Example\Infrastructure\GreetingService;
use RuntimeException;

final class Services
{
    private static ?GreetingService $greeting = null;

    public static function greeting(bool $getShared = true): GreetingService
    {
        if ($getShared && self::$greeting !== null) {
            return self::$greeting;
        }

        $settings = require __DIR__ . DIRECTORY_SEPARATOR . 'Settings.php';
        if (!is_array($settings)) {
            throw new RuntimeException('Example settings must return an array.');
        }

        $service = new GreetingService(
            ($settings['enabled'] ?? false) === true,
            min(80, max(2, (int) ($settings['max_name_length'] ?? 40))),
        );
        if ($getShared) {
            self::$greeting = $service;
        }

        return $service;
    }
}
