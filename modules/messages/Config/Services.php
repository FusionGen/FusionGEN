<?php

declare(strict_types=1);

namespace Modules\Messages\Config;

use Modules\Messages\Infrastructure\MessagesConfiguration;
use Modules\Messages\Infrastructure\PrivateMessageRepository;
use Modules\Messages\Services\MessagesPageRenderer;

final class Services
{
    private static ?MessagesConfiguration $configuration = null;
    private static ?PrivateMessageRepository $messages = null;
    private static ?MessagesPageRenderer $renderer = null;

    public static function configuration(bool $getShared = true): MessagesConfiguration
    {
        if ($getShared && self::$configuration !== null) {
            return self::$configuration;
        }

        /** @var array<string, mixed> $settings */
        $settings = require __DIR__ . DIRECTORY_SEPARATOR . 'Messages.php';
        $configuration = new MessagesConfiguration($settings);
        if ($getShared) {
            self::$configuration = $configuration;
        }

        return $configuration;
    }

    public static function messages(bool $getShared = true): PrivateMessageRepository
    {
        if ($getShared && self::$messages !== null) {
            return self::$messages;
        }

        $repository = new PrivateMessageRepository(db_connect());
        if ($getShared) {
            self::$messages = $repository;
        }

        return $repository;
    }

    public static function renderer(bool $getShared = true): MessagesPageRenderer
    {
        if ($getShared && self::$renderer !== null) {
            return self::$renderer;
        }

        $renderer = new MessagesPageRenderer(
            module_service('ucp', 'pages'),
            service('authorization'),
            self::configuration(),
        );
        if ($getShared) {
            self::$renderer = $renderer;
        }

        return $renderer;
    }
}
