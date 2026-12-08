<?php

namespace FusionGen\Authentication;

use CodeIgniter\Database\BaseConnection;
use RuntimeException;
use Throwable;

/** Indexed CMS persistence for realm-scoped account security generations. */
final class AccountSessionVersionRepository implements AccountSessionVersionStore
{
    private const TABLE = 'fg_account_security';

    /** @var array<string, int> */
    private array $versions = [];

    public function __construct(private readonly BaseConnection $database)
    {
    }

    public function version(int $realmId, int $accountId): int
    {
        $this->assertIdentity($realmId, $accountId);
        $key = $this->key($realmId, $accountId);
        if (isset($this->versions[$key])) {
            return $this->versions[$key];
        }

        try {
            $table = $this->database->protectIdentifiers(self::TABLE, true);
            $row = $this->database
                ->query(
                    'SELECT * FROM ' . $table
                        . ' WHERE realm_id = ? AND account_id = ? LIMIT 1',
                    [$realmId, $accountId],
                )
                ->getRowArray();
        } catch (Throwable $exception) {
            throw new RuntimeException(
                'The account session version is unavailable.',
                0,
                $exception,
            );
        }

        if (!is_array($row)) {
            return $this->versions[$key] = 0;
        }

        $version = $row['security_version'] ?? null;
        if (!is_numeric($version) || (int) $version < 1) {
            throw new RuntimeException('The account session version is invalid.');
        }

        return $this->versions[$key] = (int) $version;
    }

    public function invalidate(int $realmId, int $accountId): bool
    {
        $this->assertIdentity($realmId, $accountId);
        unset($this->versions[$this->key($realmId, $accountId)]);

        try {
            $table = $this->database->protectIdentifiers(self::TABLE, true);
            $result = $this->database->query(
                'INSERT INTO ' . $table
                    . ' (realm_id, account_id, security_version, updated_at)'
                    . ' VALUES (?, ?, 1, ?)'
                    . ' ON DUPLICATE KEY UPDATE'
                    . ' security_version = security_version + 1,'
                    . ' updated_at = VALUES(updated_at)',
                [$realmId, $accountId, gmdate('Y-m-d H:i:s')],
            );

            return $result !== false && $this->database->affectedRows() > 0;
        } catch (Throwable) {
            return false;
        }
    }

    private function assertIdentity(int $realmId, int $accountId): void
    {
        if ($realmId <= 0 || $accountId <= 0) {
            throw new RuntimeException('The account session identity is invalid.');
        }
    }

    private function key(int $realmId, int $accountId): string
    {
        return $realmId . ':' . $accountId;
    }
}
