<?php

declare(strict_types=1);

namespace Modules\Auth\Infrastructure;

use CodeIgniter\Database\BaseConnection;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;

/** Stores only SHA-256 token hashes in the CMS database. */
final class RememberTokenRepository implements RememberTokenStore
{
    private const TABLE = 'fg_remember_tokens';

    public function __construct(private readonly BaseConnection $database)
    {
    }

    public function find(string $selectorHash): ?RememberToken
    {
        if (!$this->validHash($selectorHash)) {
            return null;
        }

        try {
            $row = $this->database->table(self::TABLE)
                ->select('*')
                ->where('selector_hash', $selectorHash)
                ->limit(1)
                ->get()
                ->getRowArray();
        } catch (Throwable) {
            return null;
        }

        if (!is_array($row)) {
            return null;
        }

        $expiresAt = DateTimeImmutable::createFromFormat(
            '!Y-m-d H:i:s',
            (string) ($row['expires_at'] ?? ''),
            new DateTimeZone('UTC'),
        );
        $validatorHash = $row['validator_hash'] ?? null;
        if (!$expiresAt || !is_string($validatorHash) || !$this->validHash($validatorHash)) {
            return null;
        }

        return new RememberToken(
            $selectorHash,
            $validatorHash,
            (int) ($row['realm_id'] ?? 0),
            (int) ($row['account_id'] ?? 0),
            (int) ($row['security_version'] ?? -1),
            $expiresAt->getTimestamp(),
        );
    }

    public function store(RememberToken $token, int $maximumTokens): bool
    {
        return $this->persist(null, $token, $maximumTokens);
    }

    public function rotate(
        string $oldSelectorHash,
        RememberToken $token,
        int $maximumTokens,
    ): bool {
        return $this->persist($oldSelectorHash, $token, $maximumTokens);
    }

    public function revokeSelector(string $selectorHash): void
    {
        if (!$this->validHash($selectorHash)) {
            return;
        }

        try {
            $this->database->table(self::TABLE)
                ->where('selector_hash', $selectorHash)
                ->delete();
        } catch (Throwable) {
            // Authentication cleanup must never disclose or break a public request.
        }
    }

    public function revokeAccount(int $realmId, int $accountId): void
    {
        if ($realmId <= 0 || $accountId <= 0) {
            return;
        }

        try {
            $this->database->table(self::TABLE)
                ->where('realm_id', $realmId)
                ->where('account_id', $accountId)
                ->delete();
        } catch (Throwable) {
            // Authentication cleanup must never disclose or break a public request.
        }
    }

    public function revokeAccountExcept(
        int $realmId,
        int $accountId,
        ?string $selectorHash,
    ): void {
        if (
            $realmId <= 0
            || $accountId <= 0
            || ($selectorHash !== null && !$this->validHash($selectorHash))
        ) {
            return;
        }

        try {
            $builder = $this->database->table(self::TABLE)
                ->where('realm_id', $realmId)
                ->where('account_id', $accountId);
            if ($selectorHash !== null) {
                $builder->where('selector_hash !=', $selectorHash);
            }
            $builder->delete();
        } catch (Throwable) {
            // Authentication cleanup must never disclose or break a public request.
        }
    }

    public function purgeExpired(int $now): void
    {
        try {
            $this->database->table(self::TABLE)
                ->where('expires_at <', gmdate('Y-m-d H:i:s', $now))
                ->delete();
        } catch (Throwable) {
            // A later successful login retries request-driven cleanup.
        }
    }

    private function persist(
        ?string $oldSelectorHash,
        RememberToken $token,
        int $maximumTokens,
    ): bool {
        if (
            !$this->validHash($token->selectorHash)
            || !$this->validHash($token->validatorHash)
            || $token->realmId <= 0
            || $token->accountId <= 0
            || $token->securityVersion < 0
            || $maximumTokens < 1
        ) {
            return false;
        }

        try {
            $this->database->transBegin();
            if ($oldSelectorHash !== null) {
                $this->database->table(self::TABLE)
                    ->where('selector_hash', $oldSelectorHash)
                    ->delete();
                if ($this->database->affectedRows() !== 1) {
                    $this->database->transRollback();

                    return false;
                }
            }

            $now = gmdate('Y-m-d H:i:s');
            $inserted = $this->database->table(self::TABLE)->insert([
                'selector_hash' => $token->selectorHash,
                'validator_hash' => $token->validatorHash,
                'realm_id' => $token->realmId,
                'account_id' => $token->accountId,
                'security_version' => $token->securityVersion,
                'expires_at' => gmdate('Y-m-d H:i:s', $token->expiresAt),
                'created_at' => $now,
                'last_used_at' => $now,
            ]);
            if (!$inserted) {
                $this->database->transRollback();

                return false;
            }

            $this->pruneAccount($token->realmId, $token->accountId, $maximumTokens);
            if ($this->database->transStatus() === false) {
                $this->database->transRollback();

                return false;
            }
            $this->database->transCommit();

            return true;
        } catch (Throwable) {
            $this->database->transRollback();

            return false;
        }
    }

    private function pruneAccount(int $realmId, int $accountId, int $maximumTokens): void
    {
        $rows = $this->database->table(self::TABLE)
            ->select('*')
            ->where('realm_id', $realmId)
            ->where('account_id', $accountId)
            ->orderBy('last_used_at', 'DESC')
            ->orderBy('created_at', 'DESC')
            ->get()
            ->getResultArray();
        $obsolete = array_slice($rows, $maximumTokens);
        $hashes = array_values(array_filter(
            array_column($obsolete, 'selector_hash'),
            fn (mixed $hash): bool => is_string($hash) && $this->validHash($hash),
        ));
        if ($hashes !== []) {
            $this->database->table(self::TABLE)
                ->whereIn('selector_hash', $hashes)
                ->delete();
        }
    }

    private function validHash(string $hash): bool
    {
        return (bool) preg_match('/^[a-f0-9]{64}$/D', $hash);
    }
}
