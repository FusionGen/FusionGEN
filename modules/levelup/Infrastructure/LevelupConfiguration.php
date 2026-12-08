<?php

declare(strict_types=1);

namespace Modules\Levelup\Infrastructure;

use InvalidArgumentException;

final class LevelupConfiguration
{
    /** @var array<int, int> */
    private readonly array $prices;
    /** @var array<int, int> */
    private readonly array $expansionCaps;
    public readonly int $requestTtlSeconds;
    public readonly int $lockWaitSeconds;

    /** @param array<string, mixed> $settings */
    public function __construct(array $settings)
    {
        $this->prices = $this->map((string) ($settings['level_prices'] ?? ''), 1, 255, 0, 2_000_000_000);
        $this->expansionCaps = $this->map((string) ($settings['expansion_level_caps'] ?? ''), 0, 11, 1, 255);
        foreach (range(0, 11) as $expansion) {
            if (!isset($this->expansionCaps[$expansion])) {
                throw new InvalidArgumentException('Every supported expansion requires a level cap.');
            }
        }
        $this->requestTtlSeconds = $this->integer($settings, 'request_ttl_seconds', 60, 3_600);
        $this->lockWaitSeconds = $this->integer($settings, 'lock_wait_seconds', 0, 5);
    }

    /** @return list<array{level: int, price: int}> */
    public function plansFor(int $currentLevel, int $expansion): array
    {
        $cap = $this->cap($expansion);
        $plans = [];
        foreach ($this->prices as $level => $price) {
            if ($level > $currentLevel && $level <= $cap) {
                $plans[] = ['level' => $level, 'price' => $price];
            }
        }

        return $plans;
    }

    public function price(int $targetLevel, int $expansion): ?int
    {
        if ($targetLevel > $this->cap($expansion)) {
            return null;
        }

        return $this->prices[$targetLevel] ?? null;
    }

    public function cap(int $expansion): int
    {
        return $this->expansionCaps[$expansion]
            ?? throw new InvalidArgumentException('The realm expansion is unsupported.');
    }

    /** @return array<int, int> */
    private function map(
        string $value,
        int $minimumKey,
        int $maximumKey,
        int $minimumValue,
        int $maximumValue,
    ): array {
        $pairs = array_filter(
            array_map('trim', explode(',', $value)),
            static fn (string $pair): bool => $pair !== '',
        );
        if ($pairs === [] || count($pairs) > 32) {
            throw new InvalidArgumentException('The level mapping has an invalid size.');
        }

        $result = [];
        foreach ($pairs as $pair) {
            if (preg_match('/^(\d{1,3}):(\d{1,10})$/', $pair, $matches) !== 1) {
                throw new InvalidArgumentException('The level mapping format is invalid.');
            }
            $key = (int) $matches[1];
            $mapped = (int) $matches[2];
            if (
                $key < $minimumKey
                || $key > $maximumKey
                || $mapped < $minimumValue
                || $mapped > $maximumValue
                || isset($result[$key])
            ) {
                throw new InvalidArgumentException('The level mapping value is invalid.');
            }
            $result[$key] = $mapped;
        }
        ksort($result, SORT_NUMERIC);

        return $result;
    }

    /** @param array<string, mixed> $settings */
    private function integer(array $settings, string $key, int $minimum, int $maximum): int
    {
        $value = filter_var($settings[$key] ?? null, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => $minimum, 'max_range' => $maximum],
        ]);
        if ($value === false) {
            throw new InvalidArgumentException('The levelup integer setting is invalid: ' . $key);
        }

        return $value;
    }
}
