<?php

namespace FusionGen\Identity;

interface IdentitySession
{
    public function get(string $key): mixed;

    public function set(string $key, mixed $value): void;

    public function remove(string $key): void;

    public function regenerate(bool $destroy): void;
}
