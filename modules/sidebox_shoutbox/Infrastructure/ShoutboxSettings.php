<?php

declare(strict_types=1);

namespace Modules\SideboxShoutbox\Infrastructure;

/** Validated operator-owned shoutbox limits shared by rendering and endpoints. */
final class ShoutboxSettings
{
    public function __construct(
        public readonly int $shoutsPerPage,
        public readonly int $refreshInterval,
        public readonly int $postRateLimit,
        public readonly int $postRateWindow,
        public readonly int $readRateLimit,
        public readonly int $readRateWindow,
    ) {
    }

    public static function load(string $path): self
    {
        $values = is_file($path) ? require $path : [];
        $values = is_array($values) ? $values : [];

        return new self(
            self::integer($values['shouts_per_page'] ?? null, 5, 1, 20),
            self::integer($values['refresh_interval'] ?? null, 30, 15, 300),
            self::integer($values['post_rate_limit'] ?? null, 5, 1, 30),
            self::integer($values['post_rate_window'] ?? null, 60, 10, 3600),
            self::integer($values['read_rate_limit'] ?? null, 120, 10, 600),
            self::integer($values['read_rate_window'] ?? null, 60, 10, 3600),
        );
    }

    private static function integer(
        mixed $value,
        int $default,
        int $minimum,
        int $maximum,
    ): int {
        return is_int($value)
            ? max($minimum, min($maximum, $value))
            : $default;
    }
}
