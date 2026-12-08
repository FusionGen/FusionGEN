<?php

declare(strict_types=1);

namespace Modules\Unstuck\Services;

use CodeIgniter\Session\Session;

final class UnstuckRequestGuard
{
    private const SESSION_KEY = 'fusiongen.unstuck.requests';
    private const MAX_OUTSTANDING_REQUESTS = 10;

    public function __construct(
        private readonly Session $session,
        private readonly int $ttl,
    ) {
    }

    public function issue(): string
    {
        $requests = $this->requests();
        $token = bin2hex(random_bytes(32));
        $requests[$token] = time() + $this->ttl;
        if (count($requests) > self::MAX_OUTSTANDING_REQUESTS) {
            asort($requests);
            $requests = array_slice($requests, -self::MAX_OUTSTANDING_REQUESTS, null, true);
        }
        $this->session->set(self::SESSION_KEY, $requests);

        return $token;
    }

    public function consume(string $token): bool
    {
        if (preg_match('/^[a-f0-9]{64}$/', $token) !== 1) {
            return false;
        }
        $requests = $this->requests();
        if (!isset($requests[$token])) {
            return false;
        }
        unset($requests[$token]);
        $this->session->set(self::SESSION_KEY, $requests);

        return true;
    }

    /** @return array<string, int> */
    private function requests(): array
    {
        $stored = $this->session->get(self::SESSION_KEY);
        if (!is_array($stored)) {
            return [];
        }

        $now = time();
        $requests = [];
        foreach ($stored as $token => $expiresAt) {
            if (is_string($token) && is_int($expiresAt) && $expiresAt >= $now) {
                $requests[$token] = $expiresAt;
            }
        }

        return $requests;
    }
}
