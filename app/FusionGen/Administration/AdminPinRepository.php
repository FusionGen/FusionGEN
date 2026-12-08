<?php

declare(strict_types=1);

namespace FusionGen\Administration;

use CodeIgniter\Database\BaseConnection;
use RuntimeException;

final class AdminPinRepository
{
    public function __construct(private readonly BaseConnection $database)
    {
    }

    public function find(int $realmId, int $accountId): ?AdminPinRecord
    {
        $this->assertIdentity($realmId, $accountId);
        $row = $this->database->table('fg_admin_pins')
            ->where(['realm_id' => $realmId, 'account_id' => $accountId])
            ->get()
            ->getRowArray();
        if (!is_array($row)) {
            return null;
        }

        return new AdminPinRecord(
            is_string($row['pin_hash'] ?? null) ? $row['pin_hash'] : null,
            max(0, (int) ($row['pin_version'] ?? 0)),
        );
    }

    public function save(int $realmId, int $accountId, string $hash): AdminPinRecord
    {
        $this->assertIdentity($realmId, $accountId);
        if ($hash === '') {
            throw new RuntimeException('The ACP PIN hash is empty.');
        }
        $now = gmdate('Y-m-d H:i:s');
        $table = $this->database->protectIdentifiers('fg_admin_pins', true);
        $this->database->query(
            'INSERT INTO ' . $table
                . ' (realm_id, account_id, pin_hash, pin_version, created_at, updated_at)'
                . ' VALUES (?, ?, ?, 1, ?, ?)'
                . ' ON DUPLICATE KEY UPDATE pin_hash = VALUES(pin_hash),'
                . ' pin_version = pin_version + 1, updated_at = VALUES(updated_at)',
            [$realmId, $accountId, $hash, $now, $now],
        );

        return $this->find($realmId, $accountId)
            ?? throw new RuntimeException('The ACP PIN could not be stored.');
    }

    public function reset(int $realmId, int $accountId): void
    {
        $this->assertIdentity($realmId, $accountId);
        $now = gmdate('Y-m-d H:i:s');
        $table = $this->database->protectIdentifiers('fg_admin_pins', true);
        $this->database->query(
            'INSERT INTO ' . $table
                . ' (realm_id, account_id, pin_hash, pin_version, created_at, updated_at)'
                . ' VALUES (?, ?, NULL, 1, ?, ?)'
                . ' ON DUPLICATE KEY UPDATE pin_hash = NULL,'
                . ' pin_version = pin_version + 1, updated_at = VALUES(updated_at)',
            [$realmId, $accountId, $now, $now],
        );
    }

    /** @param list<int> $accountIds
     *  @return list<int>
     */
    public function configuredAccountIds(int $realmId, array $accountIds): array
    {
        $accountIds = array_values(array_unique(array_filter(
            $accountIds,
            static fn (int $accountId): bool => $accountId > 0,
        )));
        if ($realmId <= 0 || $accountIds === []) {
            return [];
        }
        $rows = $this->database->table('fg_admin_pins')
            ->select('account_id')
            ->where('realm_id', $realmId)
            ->where('pin_hash IS NOT NULL', null, false)
            ->whereIn('account_id', $accountIds)
            ->get()
            ->getResultArray();

        return array_map(
            static fn (array $row): int => (int) $row['account_id'],
            $rows,
        );
    }

    private function assertIdentity(int $realmId, int $accountId): void
    {
        if ($realmId <= 0 || $accountId <= 0) {
            throw new RuntimeException('The ACP PIN identity is invalid.');
        }
    }
}
