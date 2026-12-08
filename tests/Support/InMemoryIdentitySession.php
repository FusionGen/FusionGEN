<?php

namespace Tests\Support;

use FusionGen\Identity\IdentitySession;

final class InMemoryIdentitySession implements IdentitySession
{
    /** @var array<string, mixed> */
    public array $data = [];
    public int $regenerations = 0;

    public function get(string $key): mixed
    {
        return $this->data[$key] ?? null;
    }

    public function set(string $key, mixed $value): void
    {
        $this->data[$key] = $value;
    }

    public function remove(string $key): void
    {
        unset($this->data[$key]);
    }

    public function regenerate(bool $destroy): void
    {
        if (!$destroy) {
            throw new \RuntimeException('Identity session IDs must destroy the old session.');
        }

        $this->regenerations++;
    }
}
