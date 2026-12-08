<?php

declare(strict_types=1);

namespace FusionGen\Captcha;

interface CaptchaSiteverifyClient
{
    /** @param array<string, string> $payload @return array<string, mixed>|null */
    public function verify(string $endpoint, array $payload): ?array;
}
