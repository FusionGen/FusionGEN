<?php

declare(strict_types=1);

namespace FusionGen\Authentication;

use CodeIgniter\Cache\CacheInterface;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\Session\SessionInterface;
use Throwable;

/** Tracks revocable account sessions without replacing CI4's session handler. */
final class AccountDeviceSessionRegistry
{
    private const TABLE = 'fg_account_sessions';
    private const TOUCH_KEY = 'fusiongen.account_session_touch';
    private const CREATED_KEY = 'fusiongen.account_session_created';
    private const CACHE_TTL = 300;

    private ?bool $available = null;

    public function __construct(
        private readonly BaseConnection $database,
        private readonly CacheInterface $cache,
        private readonly SessionInterface $session,
        private readonly IncomingRequest $request,
        private readonly string $encryptionKey,
        private readonly int $sessionLifetime,
    ) {
    }

    public function touch(
        int $realmId,
        int $accountId,
        int $securityVersion,
    ): AccountDeviceSessionState {
        $hash = $this->currentHash();
        if (
            $hash === null
            || $realmId <= 0
            || $accountId <= 0
            || $securityVersion < 0
            || !$this->isAvailable()
        ) {
            return AccountDeviceSessionState::Unavailable;
        }

        $cached = $this->cache->get($this->cacheKey($hash));
        if ($cached === 'revoked') {
            return AccountDeviceSessionState::Revoked;
        }

        try {
            $row = $this->database->table(self::TABLE)
                ->select('*')
                ->where('session_hash', $hash)
                ->limit(1)
                ->get()
                ->getRowArray();
            if (is_array($row)) {
                $expiresAt = strtotime((string) ($row['expires_at'] ?? '') . ' UTC');
                if (
                    ($row['revoked_at'] ?? null) !== null
                    || $expiresAt === false
                    || $expiresAt <= time()
                    || (int) ($row['realm_id'] ?? 0) !== $realmId
                    || (int) ($row['account_id'] ?? 0) !== $accountId
                    || (int) ($row['security_version'] ?? -1) !== $securityVersion
                ) {
                    $this->cache->save($this->cacheKey($hash), 'revoked', self::CACHE_TTL);

                    return AccountDeviceSessionState::Revoked;
                }

                $this->refresh($hash);
                if ($this->consumeDeferredCreated($hash)) {
                    return AccountDeviceSessionState::Created;
                }
            } else {
                $now = gmdate('Y-m-d H:i:s');
                $inserted = $this->database->table(self::TABLE)->insert([
                    'session_hash' => $hash,
                    'realm_id' => $realmId,
                    'account_id' => $accountId,
                    'security_version' => $securityVersion,
                    'remember_selector_hash' => null,
                    'user_agent' => mb_substr(
                        $this->request->getHeaderLine('User-Agent'),
                        0,
                        255,
                    ),
                    'ip_address' => $this->packedIp($this->request->getIPAddress()),
                    'created_at' => $now,
                    'last_seen_at' => $now,
                    'expires_at' => gmdate(
                        'Y-m-d H:i:s',
                        time() + max(300, $this->sessionLifetime),
                    ),
                    'revoked_at' => null,
                ]);
                if ($inserted !== true) {
                    return AccountDeviceSessionState::Unavailable;
                }
                $this->markTouched($hash);
                $this->purgeExpired();

                return AccountDeviceSessionState::Created;
            }

            return AccountDeviceSessionState::Active;
        } catch (Throwable $exception) {
            log_message('warning', 'Account session tracking failed: {message}', [
                'message' => $exception->getMessage(),
            ]);

            return AccountDeviceSessionState::Unavailable;
        }
    }

    /** @return list<array<string, mixed>> */
    public function sessions(int $realmId, int $accountId): array
    {
        if ($realmId <= 0 || $accountId <= 0 || !$this->isAvailable()) {
            return [];
        }

        try {
            $rows = $this->database->table(self::TABLE)
                ->select('*')
                ->where('realm_id', $realmId)
                ->where('account_id', $accountId)
                ->where('revoked_at', null)
                ->where('expires_at >=', gmdate('Y-m-d H:i:s'))
                ->orderBy('last_seen_at', 'DESC')
                ->get()
                ->getResultArray();
        } catch (Throwable) {
            return [];
        }

        $currentHash = $this->currentHash();

        return array_map(function (array $row) use ($currentHash): array {
            $packedIp = $row['ip_address'] ?? null;
            $ip = is_string($packedIp) ? @inet_ntop($packedIp) : false;

            return [
                'hash' => (string) ($row['session_hash'] ?? ''),
                'device' => (string) ($row['user_agent'] ?? ''),
                'ip' => is_string($ip) ? $ip : '',
                'createdAt' => (string) ($row['created_at'] ?? ''),
                'lastSeenAt' => (string) ($row['last_seen_at'] ?? ''),
                'expiresAt' => (string) ($row['expires_at'] ?? ''),
                'persistent' => is_string($row['remember_selector_hash'] ?? null),
                'current' => is_string($currentHash)
                    && hash_equals((string) ($row['session_hash'] ?? ''), $currentHash),
            ];
        }, $rows);
    }

    public function bindRememberToken(
        int $realmId,
        int $accountId,
        int $securityVersion,
        string $selectorHash,
        int $expiresAt,
    ): void {
        if (!$this->validHash($selectorHash)) {
            return;
        }
        $state = $this->touch($realmId, $accountId, $securityVersion);
        if (!in_array($state, [
            AccountDeviceSessionState::Active,
            AccountDeviceSessionState::Created,
        ], true)) {
            return;
        }
        if ($state === AccountDeviceSessionState::Created) {
            $this->deferCreatedNotification();
        }

        $hash = $this->currentHash();
        if ($hash === null) {
            return;
        }

        try {
            $this->database->table(self::TABLE)
                ->where('session_hash', $hash)
                ->update([
                    'remember_selector_hash' => $selectorHash,
                    'expires_at' => gmdate('Y-m-d H:i:s', $expiresAt),
                ]);
        } catch (Throwable) {
            // Persistent login still works when optional device metadata cannot be stored.
        }
    }

    public function revokeRememberToken(string $selectorHash): void
    {
        if (!$this->validHash($selectorHash) || !$this->isAvailable()) {
            return;
        }

        try {
            $rows = $this->database->table(self::TABLE)
                ->select('session_hash')
                ->where('remember_selector_hash', $selectorHash)
                ->get()
                ->getResultArray();
            $this->revokeRows($rows);
        } catch (Throwable) {
            // Best-effort metadata cleanup must not break authentication.
        }
    }

    public function revoke(
        int $realmId,
        int $accountId,
        string $sessionHash,
    ): ?string {
        if (
            !$this->validHash($sessionHash)
            || !$this->isAvailable()
            || hash_equals($this->currentHash() ?? '', $sessionHash)
        ) {
            return null;
        }

        try {
            $row = $this->database->table(self::TABLE)
                ->select('*')
                ->where('session_hash', $sessionHash)
                ->where('realm_id', $realmId)
                ->where('account_id', $accountId)
                ->where('revoked_at', null)
                ->limit(1)
                ->get()
                ->getRowArray();
            if (!is_array($row)) {
                return null;
            }

            $this->revokeRows([$row]);
            $selector = $row['remember_selector_hash'] ?? null;

            return is_string($selector) && $this->validHash($selector)
                ? $selector
                : '';
        } catch (Throwable) {
            return null;
        }
    }

    /** @return list<string>|null */
    public function revokeOthers(int $realmId, int $accountId): ?array
    {
        $currentHash = $this->currentHash();
        if ($currentHash === null || !$this->isAvailable()) {
            return null;
        }

        try {
            $rows = $this->database->table(self::TABLE)
                ->select('*')
                ->where('realm_id', $realmId)
                ->where('account_id', $accountId)
                ->where('session_hash !=', $currentHash)
                ->where('revoked_at', null)
                ->get()
                ->getResultArray();
            $this->revokeRows($rows);

            return array_values(array_filter(
                array_column($rows, 'remember_selector_hash'),
                fn (mixed $value): bool => is_string($value) && $this->validHash($value),
            ));
        } catch (Throwable) {
            return null;
        }
    }

    public function currentRememberSelector(
        int $realmId,
        int $accountId,
    ): ?string {
        $hash = $this->currentHash();
        if ($hash === null || !$this->isAvailable()) {
            return null;
        }

        try {
            $row = $this->database->table(self::TABLE)
                ->select('remember_selector_hash')
                ->where('session_hash', $hash)
                ->where('realm_id', $realmId)
                ->where('account_id', $accountId)
                ->limit(1)
                ->get()
                ->getRowArray();
            $selector = is_array($row) ? ($row['remember_selector_hash'] ?? null) : null;

            return is_string($selector) && $this->validHash($selector) ? $selector : null;
        } catch (Throwable) {
            return null;
        }
    }

    public function currentHash(): ?string
    {
        $sessionId = session_id();
        if ($sessionId === '' || strlen($this->encryptionKey) < 16) {
            return null;
        }

        $key = hash_hkdf(
            'sha256',
            $this->encryptionKey,
            32,
            'fusiongen-account-session-registry',
        );

        return hash_hmac('sha256', $sessionId, $key);
    }

    private function deferCreatedNotification(): void
    {
        $hash = $this->currentHash();
        if ($hash !== null) {
            $this->session->set(self::CREATED_KEY, $hash);
        }
    }

    private function consumeDeferredCreated(string $hash): bool
    {
        $createdHash = $this->session->get(self::CREATED_KEY);
        if (!is_string($createdHash) || !hash_equals($createdHash, $hash)) {
            return false;
        }

        $this->session->remove(self::CREATED_KEY);

        return true;
    }

    public function isAvailable(): bool
    {
        if ($this->available !== null) {
            return $this->available;
        }

        try {
            return $this->available = $this->database->tableExists(self::TABLE);
        } catch (Throwable) {
            return $this->available = false;
        }
    }

    private function refresh(string $hash): void
    {
        $lastTouch = $this->session->get(self::TOUCH_KEY);
        if (
            is_array($lastTouch)
            && ($lastTouch['hash'] ?? null) === $hash
            && is_int($lastTouch['at'] ?? null)
            && $lastTouch['at'] >= time() - self::CACHE_TTL
        ) {
            return;
        }

        $expiresAt = gmdate(
            'Y-m-d H:i:s',
            time() + max(300, $this->sessionLifetime),
        );
        $this->database->table(self::TABLE)
            ->where('session_hash', $hash)
            ->set('last_seen_at', gmdate('Y-m-d H:i:s'))
            ->set(
                'expires_at',
                'GREATEST(expires_at, ' . $this->database->escape($expiresAt) . ')',
                false,
            )
            ->set('ip_address', $this->packedIp($this->request->getIPAddress()))
            ->update();
        $this->markTouched($hash);
    }

    /** @param list<array<string, mixed>> $rows */
    private function revokeRows(array $rows): void
    {
        $hashes = array_values(array_filter(
            array_column($rows, 'session_hash'),
            fn (mixed $value): bool => is_string($value) && $this->validHash($value),
        ));
        if ($hashes === []) {
            return;
        }

        $this->database->table(self::TABLE)
            ->whereIn('session_hash', $hashes)
            ->update(['revoked_at' => gmdate('Y-m-d H:i:s')]);
        foreach ($hashes as $hash) {
            $this->cache->save($this->cacheKey($hash), 'revoked', self::CACHE_TTL);
        }
    }

    private function markTouched(string $hash): void
    {
        $this->session->set(self::TOUCH_KEY, ['hash' => $hash, 'at' => time()]);
    }

    private function packedIp(string $ip): ?string
    {
        $packed = @inet_pton($ip);

        return is_string($packed) ? $packed : null;
    }

    private function purgeExpired(): void
    {
        try {
            $this->database->table(self::TABLE)
                ->groupStart()
                ->where('expires_at <', gmdate('Y-m-d H:i:s'))
                ->orWhere('revoked_at <', gmdate('Y-m-d H:i:s', time() - 2_592_000))
                ->groupEnd()
                ->delete();
        } catch (Throwable) {
            // A later new session retries request-driven cleanup.
        }
    }

    private function cacheKey(string $hash): string
    {
        return 'fg_account_session_' . $hash;
    }

    private function validHash(string $hash): bool
    {
        return (bool) preg_match('/^[a-f0-9]{64}$/D', $hash);
    }
}
