<?php

declare(strict_types=1);

namespace Modules\Unstuck\Infrastructure;

use InvalidArgumentException;

final class UnstuckConfiguration
{
    public readonly int $priceVotePoints;
    public readonly int $requestTtlSeconds;
    public readonly bool $attemptRevive;
    public readonly string $reviveCommand;
    public readonly float $homeOrientation;

    /** @param array<string, mixed> $settings */
    public function __construct(array $settings)
    {
        $this->priceVotePoints = $this->integer($settings, 'price_vote_points', 0, 2_000_000_000);
        $this->requestTtlSeconds = $this->integer($settings, 'request_ttl_seconds', 60, 3_600);
        $this->attemptRevive = filter_var(
            $settings['attempt_revive'] ?? null,
            FILTER_VALIDATE_BOOL,
            FILTER_NULL_ON_FAILURE,
        ) ?? throw new InvalidArgumentException('The unstuck revive setting is invalid.');
        $this->reviveCommand = trim((string) ($settings['revive_command'] ?? ''));
        if (
            preg_match('/^\.[a-z]{2,}(?: [a-z]+)*$/D', $this->reviveCommand) !== 1
            || strlen($this->reviveCommand) > 60
        ) {
            throw new InvalidArgumentException('The unstuck revive command is invalid.');
        }
        $this->homeOrientation = $this->decimal($settings, 'home_orientation');
    }

    /** @param array<string, mixed> $settings */
    private function integer(array $settings, string $key, int $minimum, int $maximum): int
    {
        $value = filter_var($settings[$key] ?? null, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => $minimum, 'max_range' => $maximum],
        ]);
        if ($value === false) {
            throw new InvalidArgumentException('The unstuck integer setting is invalid: ' . $key);
        }

        return $value;
    }

    /** @param array<string, mixed> $settings */
    private function decimal(array $settings, string $key): float
    {
        $value = $settings[$key] ?? null;
        if (!is_numeric($value) || !is_finite((float) $value)) {
            throw new InvalidArgumentException('The unstuck coordinate setting is invalid: ' . $key);
        }

        return (float) $value;
    }
}
