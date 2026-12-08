<?php

declare(strict_types=1);

namespace Modules\Auth\Infrastructure;

use InvalidArgumentException;

/** Operator-owned policy for persistent sign-in tokens. */
final readonly class RememberMeConfiguration
{
    public function __construct(
        public bool $enabled,
        public string $cookieName,
        public int $lifetime,
        public int $maximumTokens,
    ) {
        if (!preg_match('/^[A-Za-z0-9_-]{1,40}$/D', $cookieName)) {
            throw new InvalidArgumentException('The remember-me cookie name is invalid.');
        }
        if ($lifetime < 3600 || $lifetime > 31_536_000) {
            throw new InvalidArgumentException('The remember-me lifetime is invalid.');
        }
        if ($maximumTokens < 1 || $maximumTokens > 100) {
            throw new InvalidArgumentException('The remember-me token limit is invalid.');
        }
    }

    /** @param array<string, mixed> $values */
    public static function fromArray(array $values): self
    {
        return new self(
            (bool) ($values['remember_me_enabled'] ?? true),
            is_string($values['remember_me_cookie'] ?? null)
                ? $values['remember_me_cookie']
                : 'fusiongen_remember',
            is_int($values['remember_me_lifetime'] ?? null)
                ? $values['remember_me_lifetime']
                : 2_592_000,
            is_int($values['remember_me_max_tokens'] ?? null)
                ? $values['remember_me_max_tokens']
                : 10,
        );
    }
}
