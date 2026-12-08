<?php

declare(strict_types=1);

namespace FusionGen\Administration;

use CodeIgniter\Session\SessionInterface;
use FusionGen\Identity\Principal;

/** Keeps the short-lived ACP step-up grant and the authorized return target. */
final class AdminAccessSession
{
    private const ACCESS_KEY = 'fusiongen.admin_access';
    private const PENDING_KEY = 'fusiongen.admin_pending';

    public function __construct(
        private readonly SessionInterface $session,
        private readonly int $idleTimeout,
        private readonly int $absoluteTimeout,
    ) {
    }

    public function isGranted(
        Principal $principal,
        int $realmId,
        AdminPinRecord $pin,
    ): bool {
        $grant = $this->session->get(self::ACCESS_KEY);
        if (
            !is_array($grant)
            || ($grant['account_id'] ?? null) !== $principal->accountId
            || ($grant['realm_id'] ?? null) !== $realmId
            || ($grant['pin_version'] ?? null) !== $pin->version
            || !is_int($grant['verified_at'] ?? null)
            || !is_int($grant['last_activity'] ?? null)
            || time() - $grant['last_activity'] > $this->idleTimeout
            || time() - $grant['verified_at'] > $this->absoluteTimeout
        ) {
            $this->clearGrant();

            return false;
        }

        $grant['last_activity'] = time();
        $this->session->set(self::ACCESS_KEY, $grant);

        return true;
    }

    public function grant(Principal $principal, int $realmId, int $version): void
    {
        $now = time();
        $this->session->regenerate(true);
        $this->session->set(self::ACCESS_KEY, [
            'account_id' => $principal->accountId,
            'realm_id' => $realmId,
            'pin_version' => $version,
            'verified_at' => $now,
            'last_activity' => $now,
        ]);
    }

    public function remember(string $permission, string $returnPath): void
    {
        $path = '/' . ltrim($returnPath, '/');
        if (str_starts_with($path, '//') || str_contains($path, "\r") || str_contains($path, "\n")) {
            $path = '/admin';
        }
        $this->session->set(self::PENDING_KEY, [
            'permission' => $permission,
            'return_path' => $path,
            'created_at' => time(),
        ]);
    }

    /** @return array{permission: string, return_path: string}|null */
    public function pending(): ?array
    {
        $pending = $this->session->get(self::PENDING_KEY);
        if (
            !is_array($pending)
            || !is_string($pending['permission'] ?? null)
            || !is_string($pending['return_path'] ?? null)
            || !is_int($pending['created_at'] ?? null)
            || time() - $pending['created_at'] > 900
        ) {
            $this->clearPending();

            return null;
        }

        return [
            'permission' => $pending['permission'],
            'return_path' => $pending['return_path'],
        ];
    }

    public function clearGrant(): void
    {
        $this->session->remove(self::ACCESS_KEY);
    }

    public function clearPending(): void
    {
        $this->session->remove(self::PENDING_KEY);
    }
}
