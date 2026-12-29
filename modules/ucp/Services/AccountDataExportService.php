<?php

declare(strict_types=1);

namespace Modules\Ucp\Services;

use CodeIgniter\Database\BaseConnection;
use FusionGen\Emulators\CoreDefinition;
use FusionGen\Emulators\EmulatorRegistry;
use FusionGen\Realms\RealmCharacterDatabase;
use FusionGen\Realms\RealmRegistry;
use RuntimeException;
use Throwable;

/** Builds a portable account export without credential or session secrets. */
final class AccountDataExportService
{
    private const AUTHENTICATION_SECRETS = [
        'v',
        's',
        'password',
        'sha_pass_hash',
        'sessionkey',
        'session_key',
        'verifier',
        'salt',
        'token',
        'secret',
        'key_hash',
    ];

    private const CMS_SECRET_FIELDS = [
        'session_hash',
        'remember_selector_hash',
        'request_key',
        'delivery_log',
    ];

    public function __construct(
        private readonly BaseConnection $cms,
        private readonly BaseConnection $accounts,
        private readonly CoreDefinition $accountCore,
        private readonly RealmRegistry $realms,
        private readonly RealmCharacterDatabase $characters,
    ) {
    }

    /** @return array<string, mixed> */
    public function export(int $accountId, string $username): array
    {
        if ($accountId <= 0 || $username === '') {
            throw new RuntimeException('Account export identity is invalid.');
        }

        $account = $this->authenticationAccount($accountId, $username);
        if ($account === null) {
            throw new RuntimeException('Account export source is unavailable.');
        }

        return [
            'format' => 'fusiongen-account-export',
            'format_version' => 1,
            'generated_at' => gmdate(DATE_ATOM),
            'account' => [
                'authentication' => $this->sanitizeRows([$account], true)[0],
                'access' => $this->authenticationRows('account_access', $accountId),
                'bans' => $this->authenticationRows('account_banned', $accountId),
                'login_history' => $this->authenticationRows(
                    'account_logons',
                    $accountId,
                    'accountId',
                ),
                'profile' => $this->rowBy('account_data', 'id', $accountId),
                'groups' => $this->groups($accountId),
            ],
            'content' => [
                'articles' => $this->rowsBy('articles', 'author_id', $accountId),
                'comments' => $this->rowsBy('comments', 'author_id', $accountId),
                'private_messages' => $this->rowsByEither(
                    'private_message',
                    'user_id',
                    'sender_id',
                    $accountId,
                ),
                'shouts' => $this->rowsBy('shouts', 'author', $accountId),
            ],
            'activity' => [
                'account_log' => $this->rowsBy('logs', 'user_id', $accountId),
                'email_log' => $this->rowsBy('email_log', 'uid', $accountId),
                'moderation_log' => $this->moderationRows($accountId),
                'poll_votes' => $this->rowsBy(
                    'sideboxes_poll_votes',
                    'userid',
                    $accountId,
                ),
                'vote_log' => $this->rowsBy('vote_log', 'user_id', $accountId),
                'security_email_preferences' => $this->rowsBy(
                    'fg_security_email_preferences',
                    'account_id',
                    $accountId,
                ),
                'device_sessions' => $this->rowsBy(
                    'fg_account_sessions',
                    'account_id',
                    $accountId,
                ),
            ],
            'commerce' => [
                'donations' => $this->rowsBy(
                    'donations',
                    'account_id',
                    $accountId,
                ),
                'store_orders' => $this->rowsBy(
                    'store_orders',
                    'account_id',
                    $accountId,
                ),
            ],
            'realms' => $this->realmData($accountId),
        ];
    }

    /** @return array<string, mixed>|null */
    private function authenticationAccount(
        int $accountId,
        string $username,
    ): ?array {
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
            throw new RuntimeException(
                'Authentication account data is unavailable.',
                0,
                $exception,
            );
        }

        return is_array($row) ? $row : null;
    }

    /** @return list<array<string, mixed>> */
    private function authenticationRows(
        string $logicalTable,
        int $accountId,
        string $logicalColumn = 'id',
    ): array {
        if (
            !$this->accountCore->hasTable($logicalTable)
            || !$this->accountCore->hasColumn($logicalTable, $logicalColumn)
        ) {
            return [];
        }
        $table = $this->accountCore->table($logicalTable);
        $column = $this->accountCore->column($logicalTable, $logicalColumn);
        if (
            !$this->accounts->tableExists($table)
            || !$this->accounts->fieldExists($column, $table)
        ) {
            return [];
        }

        try {
            $rows = $this->accounts
                ->table($table)
                ->select('*')
                ->where($column, $accountId)
                ->get()
                ->getResultArray();
        } catch (Throwable $exception) {
            throw new RuntimeException(
                'Authentication account data is unavailable.',
                0,
                $exception,
            );
        }

        return $this->sanitizeRows($rows, true);
    }

    /** @return list<array<string, mixed>> */
    private function groups(int $accountId): array
    {
        if (
            !$this->hasColumns('acl_account_groups', ['account_id', 'group_id'])
            || !$this->hasColumns('acl_groups', ['id', 'name'])
        ) {
            return [];
        }

        try {
            $rows = $this->cms
                ->table('acl_account_groups AS membership')
                ->select('groups.*')
                ->join(
                    'acl_groups AS groups',
                    'groups.id = membership.group_id',
                )
                ->where('membership.account_id', $accountId)
                ->orderBy('groups.id', 'ASC')
                ->get()
                ->getResultArray();
        } catch (Throwable $exception) {
            throw new RuntimeException(
                'Account group data is unavailable.',
                0,
                $exception,
            );
        }

        return $this->sanitizeRows($rows);
    }

    /** @return list<array<string, mixed>> */
    private function moderationRows(int $accountId): array
    {
        if (!$this->hasColumns('mod_logs', ['mod', 'affected', 'isAcc'])) {
            return [];
        }

        try {
            $rows = $this->cms
                ->table('mod_logs')
                ->select('*')
                ->groupStart()
                ->where('mod', $accountId)
                ->orGroupStart()
                ->where('affected', $accountId)
                ->where('isAcc', 1)
                ->groupEnd()
                ->groupEnd()
                ->get()
                ->getResultArray();
        } catch (Throwable $exception) {
            throw new RuntimeException(
                'Account moderation data is unavailable.',
                0,
                $exception,
            );
        }

        return $this->sanitizeRows($rows);
    }

    /** @return list<array<string, mixed>> */
    private function realmData(int $accountId): array
    {
        $realms = [];
        foreach ($this->realms->all() as $realm) {
            $definition = EmulatorRegistry::for($realm->emulator);
            if (
                !$definition->hasTable('characters')
                || !$definition->hasColumn('characters', 'account')
                || !$definition->hasColumn('characters', 'guid')
            ) {
                throw new RuntimeException(
                    'A realm does not provide the required character mapping.',
                );
            }

            try {
                $database = $this->characters->connection($realm);
                $table = $definition->table('characters');
                $accountColumn = $definition->column('characters', 'account');
                $guidColumn = $definition->column('characters', 'guid');
                if (
                    !$database->tableExists($table)
                    || !$database->fieldExists($accountColumn, $table)
                    || !$database->fieldExists($guidColumn, $table)
                ) {
                    throw new RuntimeException(
                        'A realm character schema is incompatible.',
                    );
                }
                $builder = $database->table($table)->select('*');
                if ($definition->hasColumn('characters', 'deletedAccount')) {
                    $deletedAccountColumn = $definition->column(
                        'characters',
                        'deletedAccount',
                    );
                    if ($database->fieldExists($deletedAccountColumn, $table)) {
                        $builder
                            ->groupStart()
                            ->where($accountColumn, $accountId)
                            ->orWhere($deletedAccountColumn, $accountId)
                            ->groupEnd();
                    } else {
                        $builder->where($accountColumn, $accountId);
                    }
                } else {
                    $builder->where($accountColumn, $accountId);
                }
                $characters = $builder
                    ->orderBy($guidColumn, 'ASC')
                    ->get()
                    ->getResultArray();
                $tickets = $this->tickets(
                    $database,
                    $definition,
                    array_values(array_filter(array_map(
                        static fn (array $row): int => (int) (
                            $row[$guidColumn] ?? 0
                        ),
                        $characters,
                    ))),
                );
            } catch (Throwable $exception) {
                throw new RuntimeException(
                    'Realm account data is unavailable.',
                    0,
                    $exception,
                );
            }

            $realms[] = [
                'id' => $realm->id,
                'name' => $realm->name,
                'emulator' => $realm->emulator,
                'expansion' => $realm->expansion,
                'characters' => $this->sanitizeRows($characters),
                'tickets' => $this->sanitizeRows($tickets),
            ];
        }

        return $realms;
    }

    /**
     * @param list<int> $characterGuids
     * @return list<array<string, mixed>>
     */
    private function tickets(
        BaseConnection $database,
        CoreDefinition $definition,
        array $characterGuids,
    ): array {
        if (
            $characterGuids === []
            || !$definition->hasTable('gm_tickets')
            || !$definition->hasColumn('gm_tickets', 'guid')
        ) {
            return [];
        }
        $table = $definition->table('gm_tickets');
        $guidColumn = $definition->column('gm_tickets', 'guid');
        if (
            !$database->tableExists($table)
            || !$database->fieldExists($guidColumn, $table)
        ) {
            return [];
        }

        return $database
            ->table($table)
            ->select('*')
            ->whereIn($guidColumn, $characterGuids)
            ->get()
            ->getResultArray();
    }

    /** @return array<string, mixed>|null */
    private function rowBy(string $table, string $column, int $value): ?array
    {
        $rows = $this->rowsBy($table, $column, $value);

        return $rows[0] ?? null;
    }

    /** @return list<array<string, mixed>> */
    private function rowsBy(string $table, string $column, int $value): array
    {
        if (!$this->hasColumns($table, [$column])) {
            return [];
        }

        try {
            $rows = $this->cms
                ->table($table)
                ->select('*')
                ->where($column, $value)
                ->get()
                ->getResultArray();
        } catch (Throwable $exception) {
            throw new RuntimeException(
                'CMS account data is unavailable.',
                0,
                $exception,
            );
        }

        return $this->sanitizeRows($rows);
    }

    /** @return list<array<string, mixed>> */
    private function rowsByEither(
        string $table,
        string $first,
        string $second,
        int $value,
    ): array {
        if (!$this->hasColumns($table, [$first, $second])) {
            return [];
        }

        try {
            $rows = $this->cms
                ->table($table)
                ->select('*')
                ->groupStart()
                ->where($first, $value)
                ->orWhere($second, $value)
                ->groupEnd()
                ->get()
                ->getResultArray();
        } catch (Throwable $exception) {
            throw new RuntimeException(
                'CMS account data is unavailable.',
                0,
                $exception,
            );
        }

        return $this->sanitizeRows($rows);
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

    /**
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    private function sanitizeRows(
        array $rows,
        bool $authentication = false,
    ): array {
        return array_map(function (array $row) use ($authentication): array {
            foreach (array_keys($row) as $field) {
                $normalized = strtolower($field);
                if (
                    ($authentication && $this->isAuthenticationSecret(
                        $normalized,
                    ))
                    || in_array($normalized, self::CMS_SECRET_FIELDS, true)
                ) {
                    unset($row[$field]);
                    continue;
                }
                $row[$field] = $this->normalizeValue($field, $row[$field]);
            }

            return $row;
        }, $rows);
    }

    private function isAuthenticationSecret(string $field): bool
    {
        if (in_array($field, self::AUTHENTICATION_SECRETS, true)) {
            return true;
        }

        foreach ([
            'password',
            'passwd',
            'pass_hash',
            'session',
            'token',
            'secret',
            'verifier',
            'salt',
        ] as $fragment) {
            if (str_contains($field, $fragment)) {
                return true;
            }
        }

        return false;
    }

    private function normalizeValue(string $field, mixed $value): mixed
    {
        if (!is_string($value) || mb_check_encoding($value, 'UTF-8')) {
            return $value;
        }
        if (
            str_contains(strtolower($field), 'ip')
            && in_array(strlen($value), [4, 16], true)
        ) {
            $address = inet_ntop($value);
            if (is_string($address)) {
                return $address;
            }
        }

        return 'base64:' . base64_encode($value);
    }
}
