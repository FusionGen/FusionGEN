<?php

declare(strict_types=1);

namespace Modules\SideboxDiscord\Infrastructure;

/** Validates operator-owned values before they reach a URL or Smarty. */
final readonly class DiscordConfiguration
{
    private const ALLOWED_INVITE_HOSTS = [
        'discord.com',
        'discord.gg',
        'www.discord.com',
    ];

    public function __construct(
        public int $style,
        public string $serverId,
        public string $inviteLink,
    ) {
    }

    public static function load(string $path): self
    {
        $values = require $path;
        $values = is_array($values) ? $values : [];

        return new self(
            self::style($values['style'] ?? null),
            self::serverId($values['server_id'] ?? null),
            self::inviteLink($values['invite_link'] ?? null),
        );
    }

    public function configured(): bool
    {
        return $this->serverId !== '';
    }

    public function hasInvite(): bool
    {
        return $this->inviteLink !== '';
    }

    public function widgetUrl(): string
    {
        if (!$this->configured()) {
            return '';
        }

        if ($this->style === 0) {
            return 'https://discord.com/widget?id=' . $this->serverId . '&theme=dark';
        }

        return 'https://discord.com/api/guilds/'
            . $this->serverId
            . '/widget.png?style=banner'
            . $this->style;
    }

    private static function style(mixed $value): int
    {
        if (
            (!is_int($value) && !is_string($value))
            || filter_var($value, FILTER_VALIDATE_INT) === false
        ) {
            return 2;
        }

        return max(0, min(4, (int) $value));
    }

    private static function serverId(mixed $value): string
    {
        if (!is_string($value) && !is_int($value)) {
            return '';
        }

        $value = trim((string) $value);

        return preg_match('/^[1-9][0-9]{16,19}$/D', $value) === 1 ? $value : '';
    }

    private static function inviteLink(mixed $value): string
    {
        if (!is_string($value)) {
            return '';
        }

        $value = trim($value);
        if ($value === '' || strlen($value) > 255 || filter_var($value, FILTER_VALIDATE_URL) === false) {
            return '';
        }

        $parts = parse_url($value);
        if (!is_array($parts)) {
            return '';
        }

        $host = strtolower((string) ($parts['host'] ?? ''));
        if (
            strtolower((string) ($parts['scheme'] ?? '')) !== 'https'
            || !in_array($host, self::ALLOWED_INVITE_HOSTS, true)
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['port'])
            || isset($parts['query'])
            || isset($parts['fragment'])
        ) {
            return '';
        }

        $path = (string) ($parts['path'] ?? '');
        $pattern = $host === 'discord.gg'
            ? '#^/[A-Za-z0-9_-]{2,64}/?$#D'
            : '#^/invite/[A-Za-z0-9_-]{2,64}/?$#D';

        return preg_match($pattern, $path) === 1 ? $value : '';
    }
}
