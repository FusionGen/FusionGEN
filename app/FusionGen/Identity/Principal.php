<?php

namespace FusionGen\Identity;

use InvalidArgumentException;

/** Immutable authenticated identity. It deliberately contains no credential material. */
final class Principal
{
    public function __construct(
        public readonly int $accountId,
        public readonly string $username,
        public readonly string $nickname,
        public readonly string $locale,
    ) {
        if ($accountId <= 0 || $username === '' || $nickname === '' || !preg_match('/^[a-z]{2}$/', $locale)) {
            throw new InvalidArgumentException('Principal data is invalid.');
        }
    }

    /** @return array{accountId: int, username: string, nickname: string, locale: string} */
    public function toSession(): array
    {
        return [
            'accountId' => $this->accountId,
            'username' => $this->username,
            'nickname' => $this->nickname,
            'locale' => $this->locale,
        ];
    }
}
