<?php

namespace Modules\Register\Infrastructure;

use RuntimeException;

final class RegistrationConfiguration
{
    /** @param array<string, mixed> $values */
    public function __construct(array $values)
    {
        $this->emailActivation = $this->boolean($values, 'email_activation');
        $this->battleNet = $this->boolean($values, 'battle_net');
        $battleNetScheme = $values['battle_net_scheme'] ?? null;
        $schemes = ['sph', 'srp6_v1', 'srp6_v2'];
        if (
            !is_string($battleNetScheme)
            || !in_array($battleNetScheme, $schemes, true)
        ) {
            throw new RuntimeException(
                'Register configuration contains an invalid battle_net_scheme value.',
            );
        }
        $this->battleNetScheme = $battleNetScheme;
        $this->activationLifetime = $this->integer(
            $values,
            'activation_lifetime',
            300,
            604800,
        );
        $this->requestThreshold = $this->integer(
            $values,
            'request_threshold',
            3,
            1000,
        );
        $this->blockDuration = $this->integer(
            $values,
            'block_duration',
            60,
            86400,
        );
    }

    public readonly bool $emailActivation;
    public readonly bool $battleNet;
    public readonly string $battleNetScheme;
    public readonly int $activationLifetime;
    public readonly int $requestThreshold;
    public readonly int $blockDuration;

    /** @param array<string, mixed> $values */
    private function boolean(array $values, string $key): bool
    {
        $value = $values[$key] ?? null;
        if (!is_bool($value)) {
            throw new RuntimeException('Register configuration contains an invalid ' . $key . ' value.');
        }

        return $value;
    }

    /** @param array<string, mixed> $values */
    private function integer(
        array $values,
        string $key,
        int $minimum,
        int $maximum,
    ): int {
        $value = $values[$key] ?? null;
        if (!is_int($value) || $value < $minimum || $value > $maximum) {
            throw new RuntimeException('Register configuration contains an invalid ' . $key . ' value.');
        }

        return $value;
    }
}
