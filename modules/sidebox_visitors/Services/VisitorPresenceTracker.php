<?php

namespace Modules\SideboxVisitors\Services;

use CodeIgniter\Session\Session;
use FusionGen\Identity\IdentityService;
use Modules\SideboxVisitors\Infrastructure\VisitorPresenceRepository;
use RuntimeException;

/** Throttles presence writes and removes a previous row after session rotation. */
final class VisitorPresenceTracker
{
    private const SESSION_STATE = 'fusiongen.visitor_presence';

    public function __construct(
        private readonly VisitorPresenceRepository $presence,
        private readonly IdentityService $identity,
        private readonly Session $session,
        private readonly string $secret,
        private readonly int $onlineWindow,
        private readonly int $writeInterval = 30,
    ) {
    }

    public function touch(): void
    {
        $sessionId = session_id();
        if ($sessionId === '' || strlen($this->secret) < 16) {
            throw new RuntimeException('Visitor presence cannot derive a secure session key.');
        }
        $key = hash_hmac('sha256', $sessionId, $this->secret);
        $accountId = $this->identity->current()?->accountId;
        $now = time();
        $state = $this->session->get(self::SESSION_STATE);
        if (
            is_array($state)
            && ($state['key'] ?? null) === $key
            && ($state['account'] ?? null) === ($accountId ?? 0)
            && is_int($state['touched'] ?? null)
            && $state['touched'] >= $now - $this->writeInterval
        ) {
            return;
        }

        $previous = is_array($state) && is_string($state['key'] ?? null) ? $state['key'] : '';
        if ($previous !== '' && !hash_equals($previous, $key)) {
            $this->presence->remove($previous);
        }
        $this->presence->touch($key, $accountId, $now, $now - $this->onlineWindow);
        $this->session->set(self::SESSION_STATE, [
            'key' => $key,
            'account' => $accountId ?? 0,
            'touched' => $now,
        ]);
    }
}
