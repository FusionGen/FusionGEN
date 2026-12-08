<?php

namespace Modules\SideboxVisitors\Config;

use Config\Database;
use Config\Encryption;
use Modules\SideboxVisitors\Infrastructure\VisitorPresenceRepository;
use Modules\SideboxVisitors\Infrastructure\VisitorPresenceView;
use Modules\SideboxVisitors\Services\VisitorPresenceTracker;

final class Services
{
    private static ?VisitorPresenceRepository $presence = null;
    private static ?VisitorPresenceTracker $tracker = null;
    private static ?VisitorPresenceView $view = null;

    public static function presence(bool $getShared = true): VisitorPresenceRepository
    {
        if ($getShared && self::$presence !== null) {
            return self::$presence;
        }
        $repository = new VisitorPresenceRepository(Database::connect());
        if ($getShared) {
            self::$presence = $repository;
        }

        return $repository;
    }

    public static function tracker(bool $getShared = true): VisitorPresenceTracker
    {
        if ($getShared && self::$tracker !== null) {
            return self::$tracker;
        }
        $configuration = self::configuration();
        $tracker = new VisitorPresenceTracker(
            self::presence(),
            service('identity'),
            service('session'),
            config(Encryption::class)->key,
            $configuration['online_window_seconds'],
        );
        if ($getShared) {
            self::$tracker = $tracker;
        }

        return $tracker;
    }

    public static function view(bool $getShared = true): VisitorPresenceView
    {
        if ($getShared && self::$view !== null) {
            return self::$view;
        }
        $view = new VisitorPresenceView(
            self::presence(),
            self::tracker(),
            service('smartyRenderer'),
            self::configuration(),
        );
        if ($getShared) {
            self::$view = $view;
        }

        return $view;
    }

    /** @return array{online_window_seconds: int, refresh_interval: int, max_members: int} */
    private static function configuration(): array
    {
        $configuration = require __DIR__ . DIRECTORY_SEPARATOR . 'Visitors.php';
        $configuration = is_array($configuration) ? $configuration : [];

        return [
            'online_window_seconds' => self::integer($configuration['online_window_seconds'] ?? null, 300, 60, 3600),
            'refresh_interval' => self::integer($configuration['refresh_interval'] ?? null, 60, 15, 300),
            'max_members' => self::integer($configuration['max_members'] ?? null, 50, 1, 200),
        ];
    }

    private static function integer(mixed $value, int $default, int $minimum, int $maximum): int
    {
        return is_int($value) ? max($minimum, min($maximum, $value)) : $default;
    }
}
