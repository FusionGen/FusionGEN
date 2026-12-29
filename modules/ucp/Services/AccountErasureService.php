<?php

declare(strict_types=1);

namespace Modules\Ucp\Services;

use CodeIgniter\Database\BaseConnection;
use FusionGen\Email\MailQueueRepository;
use FusionGen\Emulators\CoreDefinition;
use FusionGen\Emulators\EmulatorRegistry;
use FusionGen\Realms\RealmCharacterDatabase;
use FusionGen\Realms\RealmConsoleClient;
use FusionGen\Realms\RealmDescriptor;
use FusionGen\Realms\RealmRegistry;
use Modules\Ucp\Domain\AccountErasureException;
use Throwable;

/** Performs a fail-closed, immediate erasure across CMS, auth and every realm. */
final class AccountErasureService
{
    public function __construct(
        private readonly BaseConnection $cms,
        private readonly BaseConnection $accounts,
        private readonly CoreDefinition $accountCore,
        private readonly RealmRegistry $realms,
        private readonly RealmCharacterDatabase $characters,
        private readonly RealmConsoleClient $console,
        private readonly MailQueueRepository $mailQueue,
    ) {
    }

    /**
     * @throws AccountErasureException
     */
    public function erase(int $accountId, string $username): void
    {
        if ($accountId <= 0 || $username === '') {
            throw new AccountErasureException(
                AccountErasureException::OPERATION_FAILED,
            );
        }

        $account = $this->account($accountId, $username);
        if ($account === null) {
            throw new AccountErasureException(
                AccountErasureException::OPERATION_FAILED,
            );
        }

        $emailColumn = $this->accountCore->hasColumn('account', 'email')
            ? $this->accountCore->column('account', 'email')
            : null;
        $email = $emailColumn !== null
            ? trim((string) ($account[$emailColumn] ?? ''))
            : '';
        $plans = $this->realmPlans($accountId);
        $characterConnections = $this->characterConnections($plans);

        try {
            $this->probeConsoles($plans);
            $this->begin($characterConnections);
            $this->markCharacters($plans, $accountId);
            $this->commit($characterConnections);
        } catch (AccountErasureException $exception) {
            $this->rollback($characterConnections);

            throw $exception;
        } catch (Throwable $exception) {
            $this->rollback($characterConnections);
            throw new AccountErasureException(
                AccountErasureException::OPERATION_FAILED,
                $exception,
            );
        }

        try {
            $this->deleteCharacters($plans);
        } catch (Throwable $exception) {
            log_message(
                'error',
                'Core-native character deletion failed: {message}',
                ['message' => $exception->getMessage()],
            );

            throw new AccountErasureException(
                AccountErasureException::REALM_UNAVAILABLE,
                $exception,
            );
        }

        $accountConnections = $this->accountConnections();
        try {
            $this->begin($accountConnections);
            $this->purgeAuthenticationAccount($accountId, $username);
            $this->purgeCmsAccount($accountId, $username, $email);
            $this->commit($accountConnections);
        } catch (AccountErasureException $exception) {
            $this->rollback($accountConnections);

            throw $exception;
        } catch (Throwable $exception) {
            $this->rollback($accountConnections);
            log_message(
                'error',
                'Immediate account erasure failed after preflight: {message}',
                ['message' => $exception->getMessage()],
            );

            throw new AccountErasureException(
                AccountErasureException::OPERATION_FAILED,
                $exception,
            );
        }
    }

    /** @return array<string, mixed>|null */
    private function account(int $accountId, string $username): ?array
    {
        try {
            $row = $this->accounts
                ->table($this->accountCore->table('account'))
                ->select('*')
                ->where(
                    $this->accountCore->column('account', 'id'),
                    $accountId,
                )
                ->where(
                    $this->accountCore->column('account', 'username'),
                    $username,
                )
                ->limit(1)
                ->get()
                ->getRowArray();
        } catch (Throwable $exception) {
            throw new AccountErasureException(
                AccountErasureException::OPERATION_FAILED,
                $exception,
            );
        }

        return is_array($row) ? $row : null;
    }

    /**
     * @return list<array{
     *     realm: RealmDescriptor,
     *     database: BaseConnection,
     *     definition: CoreDefinition,
     *     rows: list<array<string, mixed>>
     * }>
     */
    private function realmPlans(int $accountId): array
    {
        $plans = [];
        foreach ($this->realms->all() as $realm) {
            $definition = EmulatorRegistry::for($realm->emulator);
            foreach ([
                'guid',
                'account',
                'name',
                'online',
                'deletedAccount',
                'deletedName',
                'deletedAt',
            ] as $column) {
                if (!$definition->hasColumn('characters', $column)) {
                    throw new AccountErasureException(
                        AccountErasureException::SCHEMA_UNSUPPORTED,
                    );
                }
            }

            try {
                $database = $this->characters->connection($realm);
                $table = $definition->table('characters');
                foreach ([
                    'guid',
                    'account',
                    'name',
                    'online',
                    'deletedAccount',
                    'deletedName',
                    'deletedAt',
                ] as $logicalColumn) {
                    if (!$database->fieldExists(
                        $definition->column('characters', $logicalColumn),
                        $table,
                    )) {
                        throw new AccountErasureException(
                            AccountErasureException::SCHEMA_UNSUPPORTED,
                        );
                    }
                }
                $rows = $database->table($table)
                    ->select('*')
                    ->groupStart()
                    ->where(
                        $definition->column('characters', 'account'),
                        $accountId,
                    )
                    ->orWhere(
                        $definition->column('characters', 'deletedAccount'),
                        $accountId,
                    )
                    ->groupEnd()
                    ->get()
                    ->getResultArray();
            } catch (AccountErasureException $exception) {
                throw $exception;
            } catch (Throwable $exception) {
                log_message(
                    'warning',
                    'Account erasure preflight failed for realm {realm}: {message}',
                    [
                        'realm' => $realm->id,
                        'message' => $exception->getMessage(),
                    ],
                );

                throw new AccountErasureException(
                    AccountErasureException::REALM_UNAVAILABLE,
                    $exception,
                );
            }

            $onlineColumn = $definition->column('characters', 'online');
            foreach ($rows as $row) {
                if ((int) ($row[$onlineColumn] ?? 0) !== 0) {
                    throw new AccountErasureException(
                        AccountErasureException::CHARACTERS_ONLINE,
                    );
                }
            }

            $plans[] = [
                'realm' => $realm,
                'database' => $database,
                'definition' => $definition,
                'rows' => $rows,
            ];
        }

        return $plans;
    }

    /**
     * @param list<array{
     *     realm: RealmDescriptor,
     *     database: BaseConnection,
     *     definition: CoreDefinition,
     *     rows: list<array<string, mixed>>
     * }> $plans
     * @return list<BaseConnection>
     */
    private function characterConnections(array $plans): array
    {
        $connections = [];
        foreach ($plans as $plan) {
            $database = $plan['database'];
            $connections[spl_object_id($database)] = $database;
        }

        return array_values($connections);
    }

    /** @return list<BaseConnection> */
    private function accountConnections(): array
    {
        return spl_object_id($this->cms) === spl_object_id($this->accounts)
            ? [$this->cms]
            : [$this->accounts, $this->cms];
    }

    /** @param list<BaseConnection> $connections */
    private function begin(array $connections): void
    {
        $started = [];
        foreach ($connections as $connection) {
            if (!$connection->transBegin()) {
                $this->rollback($started);
                throw new AccountErasureException(
                    AccountErasureException::OPERATION_FAILED,
                );
            }
            $started[] = $connection;
        }
    }

    /** @param list<BaseConnection> $connections */
    private function commit(array $connections): void
    {
        foreach ($connections as $connection) {
            if (!$connection->transCommit()) {
                throw new AccountErasureException(
                    AccountErasureException::OPERATION_FAILED,
                );
            }
        }
    }

    /** @param list<BaseConnection> $connections */
    private function rollback(array $connections): void
    {
        foreach (array_reverse($connections) as $connection) {
            try {
                $connection->transRollback();
            } catch (Throwable) {
            }
        }
    }

    /**
     * @param list<array{
     *     realm: RealmDescriptor,
     *     database: BaseConnection,
     *     definition: CoreDefinition,
     *     rows: list<array<string, mixed>>
     * }> $plans
     */
    private function markCharacters(array $plans, int $accountId): void
    {
        $deletedAt = time();
        foreach ($plans as $plan) {
            $database = $plan['database'];
            $definition = $plan['definition'];
            $table = $definition->table('characters');
            $guid = $definition->column('characters', 'guid');
            $account = $definition->column('characters', 'account');
            $name = $definition->column('characters', 'name');

            foreach ($plan['rows'] as $row) {
                if ((int) ($row[$account] ?? 0) !== $accountId) {
                    continue;
                }
                $updated = $database->table($table)
                    ->where($guid, $row[$guid])
                    ->where($account, $accountId)
                    ->update([
                        $definition->column('characters', 'deletedAccount') => $accountId,
                        $definition->column('characters', 'deletedName') => (string) $row[$name],
                        $definition->column('characters', 'deletedAt') => $deletedAt,
                        $name => '',
                        $account => 0,
                    ]);
                if ($updated !== true || $database->affectedRows() !== 1) {
                    throw new AccountErasureException(
                        AccountErasureException::OPERATION_FAILED,
                    );
                }
            }
        }
    }

    /**
     * @param list<array{
     *     realm: RealmDescriptor,
     *     database: BaseConnection,
     *     definition: CoreDefinition,
     *     rows: list<array<string, mixed>>
     * }> $plans
     */
    private function probeConsoles(array $plans): void
    {
        foreach ($plans as $plan) {
            if ($plan['rows'] === []) {
                continue;
            }
            try {
                if (!$this->console->isConfigured($plan['realm'])) {
                    throw new \RuntimeException(
                        'Realm console configuration is unavailable.',
                    );
                }
                $this->console->probe($plan['realm']);
            } catch (Throwable $exception) {
                throw new AccountErasureException(
                    AccountErasureException::REALM_UNAVAILABLE,
                    $exception,
                );
            }
        }
    }

    /**
     * @param list<array{
     *     realm: RealmDescriptor,
     *     database: BaseConnection,
     *     definition: CoreDefinition,
     *     rows: list<array<string, mixed>>
     * }> $plans
     */
    private function deleteCharacters(array $plans): void
    {
        foreach ($plans as $plan) {
            $guidColumn = $plan['definition']->column('characters', 'guid');
            foreach ($plan['rows'] as $row) {
                $guid = (int) ($row[$guidColumn] ?? 0);
                if ($guid <= 0) {
                    throw new AccountErasureException(
                        AccountErasureException::OPERATION_FAILED,
                    );
                }
                $this->console->deleteCharacter($plan['realm'], $guid);
                if (!$this->characterWasDeleted(
                    $plan['database'],
                    $plan['definition'],
                    $guid,
                )) {
                    throw new AccountErasureException(
                        AccountErasureException::OPERATION_FAILED,
                    );
                }
            }
        }
    }

    private function characterWasDeleted(
        BaseConnection $database,
        CoreDefinition $definition,
        int $guid,
    ): bool {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $exists = $database
                ->table($definition->table('characters'))
                ->where(
                    $definition->column('characters', 'guid'),
                    $guid,
                )
                ->countAllResults() > 0;
            if (!$exists) {
                return true;
            }
            usleep(100_000);
        }

        return false;
    }

    private function purgeAuthenticationAccount(
        int $accountId,
        string $username,
    ): void {
        foreach (['account_access', 'account_banned'] as $logicalTable) {
            if (!$this->accountCore->hasTable($logicalTable)) {
                continue;
            }
            $table = $this->accountCore->table($logicalTable);
            if (!$this->accounts->tableExists($table)) {
                continue;
            }
            $id = $this->accountCore->hasColumn($logicalTable, 'id')
                ? $this->accountCore->column($logicalTable, 'id')
                : null;
            if ($id !== null && $this->accounts->fieldExists($id, $table)) {
                $this->accounts->table($table)->where($id, $accountId)->delete();
            }
        }

        $deleted = $this->accounts
            ->table($this->accountCore->table('account'))
            ->where($this->accountCore->column('account', 'id'), $accountId)
            ->where($this->accountCore->column('account', 'username'), $username)
            ->delete();
        if ($deleted !== true || $this->accounts->affectedRows() !== 1) {
            throw new AccountErasureException(
                AccountErasureException::OPERATION_FAILED,
            );
        }
    }

    private function purgeCmsAccount(
        int $accountId,
        string $username,
        string $email,
    ): void {
        $this->mailQueue->purgeForAccount($accountId, $username, $email);

        foreach ([
            'acl_account_groups' => 'account_id',
            'comments' => 'author_id',
            'email_log' => 'uid',
            'fg_account_security' => 'account_id',
            'fg_account_sessions' => 'account_id',
            'fg_admin_pin_attempts' => 'account_id',
            'fg_admin_pins' => 'account_id',
            'fg_remember_tokens' => 'account_id',
            'fg_security_notification_throttles' => 'account_id',
            'fg_security_email_preferences' => 'account_id',
            'fg_totp_recovery_codes' => 'account_id',
            'fg_visitor_presence' => 'account_id',
            'logs' => 'user_id',
            'shouts' => 'author',
            'sideboxes_poll_votes' => 'userid',
            'vote_log' => 'user_id',
        ] as $table => $column) {
            $this->deleteBy($table, $column, $accountId);
        }

        $this->deleteByEither(
            'private_message',
            'user_id',
            'sender_id',
            $accountId,
        );
        if ($this->hasColumns('mod_logs', ['mod', 'affected', 'isAcc'])) {
            $deleted = $this->cms->table('mod_logs')
                ->groupStart()
                ->where('mod', $accountId)
                ->orGroupStart()
                ->where('affected', $accountId)
                ->where('isAcc', 1)
                ->groupEnd()
                ->groupEnd()
                ->delete();
            $this->assertWrite($deleted);
        }

        if ($this->hasColumns('password_recovery_key', ['username', 'email'])) {
            $builder = $this->cms->table('password_recovery_key')
                ->groupStart()
                ->where('username', $username);
            if ($email !== '') {
                $builder->orWhere('email', $email);
            }
            $builder->groupEnd()->delete();
        }

        $this->updateBy(
            'articles',
            'author_id',
            $accountId,
            ['author_id' => 0],
        );
        $this->scrubDonationWebhookPayloads($accountId);
        $this->updateBy(
            'donations',
            'account_id',
            $accountId,
            ['account_id' => 0, 'payer_email' => null],
        );
        $this->updateBy(
            'donations',
            'completed_by',
            $accountId,
            ['completed_by' => null],
        );
        $this->updateBy(
            'store_orders',
            'account_id',
            $accountId,
            [
                'account_id' => 0,
                'account_name' => null,
                'cart' => '[]',
                'delivery_log' => null,
            ],
        );
        $this->updateBy(
            'store_orders',
            'refunded_by',
            $accountId,
            ['refunded_by' => null],
        );

        if (!$this->hasColumns('account_data', ['id'])) {
            throw new AccountErasureException(
                AccountErasureException::OPERATION_FAILED,
            );
        }
        $deleted = $this->cms->table('account_data')
            ->where('id', $accountId)
            ->delete();
        $this->assertWrite($deleted);
        if ($this->cms->affectedRows() !== 1) {
            throw new AccountErasureException(
                AccountErasureException::OPERATION_FAILED,
            );
        }
    }

    private function deleteBy(string $table, string $column, int $value): void
    {
        if (!$this->hasColumns($table, [$column])) {
            return;
        }
        $this->assertWrite(
            $this->cms->table($table)->where($column, $value)->delete(),
        );
    }

    private function scrubDonationWebhookPayloads(int $accountId): void
    {
        if (
            !$this->hasColumns(
                'donations',
                [
                    'account_id',
                    'gateway',
                    'gateway_order_id',
                    'gateway_transaction_id',
                ],
            )
            || !$this->hasColumns(
                'donation_webhook_events',
                ['gateway', 'resource_id', 'payload'],
            )
        ) {
            return;
        }

        $donations = $this->cms->table('donations')
            ->select('*')
            ->where('account_id', $accountId)
            ->get()
            ->getResultArray();
        foreach ($donations as $donation) {
            $gateway = trim((string) ($donation['gateway'] ?? ''));
            if ($gateway === '') {
                continue;
            }
            $resources = array_values(array_unique(array_filter([
                trim((string) ($donation['gateway_order_id'] ?? '')),
                trim((string) ($donation['gateway_transaction_id'] ?? '')),
            ], static fn (string $value): bool => $value !== '')));
            if ($resources === []) {
                continue;
            }
            $this->assertWrite(
                $this->cms->table('donation_webhook_events')
                    ->where('gateway', $gateway)
                    ->whereIn('resource_id', $resources)
                    ->update(['payload' => '{}']),
            );
        }
    }

    private function deleteByEither(
        string $table,
        string $first,
        string $second,
        int $value,
    ): void {
        if (!$this->hasColumns($table, [$first, $second])) {
            return;
        }
        $deleted = $this->cms->table($table)
            ->groupStart()
            ->where($first, $value)
            ->orWhere($second, $value)
            ->groupEnd()
            ->delete();
        $this->assertWrite($deleted);
    }

    /** @param array<string, mixed> $values */
    private function updateBy(
        string $table,
        string $column,
        int $value,
        array $values,
    ): void {
        if (!$this->hasColumns($table, [$column, ...array_keys($values)])) {
            return;
        }
        $this->assertWrite(
            $this->cms->table($table)->where($column, $value)->update($values),
        );
    }

    /** @param list<string> $columns */
    private function hasColumns(string $table, array $columns): bool
    {
        if (!$this->cms->tableExists($table)) {
            return false;
        }
        foreach ($columns as $column) {
            if (!$this->cms->fieldExists($column, $table)) {
                return false;
            }
        }

        return true;
    }

    private function assertWrite(bool $written): void
    {
        if (!$written) {
            throw new AccountErasureException(
                AccountErasureException::OPERATION_FAILED,
            );
        }
    }
}
