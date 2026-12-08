<?php

declare(strict_types=1);

namespace Modules\Register\Domain;

use InvalidArgumentException;

/** Safe, immutable account metadata exposed to enabled module listeners. */
final class AccountCreatedEvent
{
    public function __construct(
        public readonly int $accountId,
        public readonly string $username,
        public readonly int $realmId,
        public readonly string $emulator,
        public readonly int $expansion,
        public readonly ?int $referrerId = null,
    ) {
        if (
            $accountId <= 0
            || $username === ''
            || $realmId <= 0
            || $emulator === ''
            || $expansion < 0
            || $expansion > 11
            || ($referrerId !== null && $referrerId <= 0)
        ) {
            throw new InvalidArgumentException('Account-created event metadata is invalid.');
        }
    }
}
