<?php

namespace FusionGen\Identity;

use CodeIgniter\Session\SessionInterface;

final class Ci4IdentitySession implements IdentitySession
{
    public function __construct(private readonly SessionInterface $session)
    {
    }

    public function get(string $key): mixed
    {
        return $this->session->get($key);
    }

    public function set(string $key, mixed $value): void
    {
        $this->session->set($key, $value);
    }

    public function remove(string $key): void
    {
        $this->session->remove($key);
    }

    public function regenerate(bool $destroy): void
    {
        $this->session->regenerate($destroy);
    }
}
