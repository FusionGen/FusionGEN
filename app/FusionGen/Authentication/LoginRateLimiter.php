<?php

namespace FusionGen\Authentication;

use LogicException;
use Throwable;

/** Persistent, privacy-preserving login limiter keyed by a secret HMAC of the source IP. */
final class LoginRateLimiter
{
    /** @var \Closure(): int */
    private readonly \Closure $clock;

    public function __construct(
        private readonly LoginAttemptStore $attempts,
        private readonly string $secret,
        private readonly int $threshold = 5,
        private readonly int $blockDuration = 900,
        ?\Closure $clock = null,
    ) {
        if ($secret === '' || $threshold < 1 || $blockDuration < 1) {
            throw new LogicException('Login rate limiter is not configured securely.');
        }

        $this->clock = $clock ?? static fn (): int => time();
    }

    /** Returns seconds remaining, or zero when login may continue. */
    public function secondsBlocked(string $ipAddress): int
    {
        if (!$this->validIp($ipAddress)) {
            return $this->blockDuration;
        }
        try {
            $record = $this->attempts->find($this->hashIp($ipAddress));
        } catch (Throwable) {
            return $this->blockDuration;
        }
        if ($record?->blockedUntil === null) {
            return 0;
        }

        return max(0, $record->blockedUntil - ($this->clock)());
    }

    public function attempts(string $ipAddress): int
    {
        if (!$this->validIp($ipAddress)) {
            return $this->threshold;
        }
        try {
            return max(
                0,
                $this->attempts->find($this->hashIp($ipAddress))?->attempts ?? 0,
            );
        } catch (Throwable) {
            return $this->threshold;
        }
    }

    public function recordFailure(string $ipAddress): void
    {
        if (!$this->validIp($ipAddress)) {
            return;
        }
        $hash = $this->hashIp($ipAddress);
        $now = ($this->clock)();
        try {
            if ($this->attempts instanceof AtomicLoginAttemptStore) {
                $this->attempts->recordFailure(
                    $hash,
                    $this->threshold,
                    $this->blockDuration,
                    $now,
                );

                return;
            }

            $previous = $this->attempts->find($hash);
            $previousAttempts = $previous?->blockedUntil !== null
                && $previous->blockedUntil <= $now
                ? 0
                : ($previous?->attempts ?? 0);
            $attempts = $previousAttempts + 1;
            $blockedUntil = $attempts >= $this->threshold
                ? $now + $this->blockDuration
                : null;
            $this->attempts->save(
                $hash,
                new LoginAttempt($attempts, $blockedUntil),
            );
        } catch (Throwable $exception) {
            log_message('error', 'Login failure could not be rate limited: {type}', [
                'type' => $exception::class,
            ]);
        }
    }

    public function clear(string $ipAddress): void
    {
        if (!$this->validIp($ipAddress)) {
            return;
        }
        try {
            $this->attempts->remove($this->hashIp($ipAddress));
        } catch (Throwable $exception) {
            log_message('warning', 'Login rate limit could not be cleared: {type}', [
                'type' => $exception::class,
            ]);
        }
    }

    private function hashIp(string $ipAddress): string
    {
        return hash_hmac('sha256', $ipAddress, $this->secret);
    }

    private function validIp(string $ipAddress): bool
    {
        return filter_var($ipAddress, FILTER_VALIDATE_IP) !== false;
    }
}
