<?php

declare(strict_types=1);

namespace Modules\Example\Infrastructure;

final class GreetingService
{
    public function __construct(
        private readonly bool $enabled,
        private readonly int $maximumNameLength,
    ) {
    }

    public function enabled(): bool
    {
        return $this->enabled;
    }

    public function maximumNameLength(): int
    {
        return $this->maximumNameLength;
    }

    public function greeting(string $name): string
    {
        return sprintf((string) lang('Example.greeting'), $name);
    }
}
