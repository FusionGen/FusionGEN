<?php

namespace Modules\Register\Infrastructure;

use CodeIgniter\Database\BaseConnection;
use FusionGen\Emulators\BattleNetCredentialCodec;
use FusionGen\Emulators\CoreDefinition;
use FusionGen\Emulators\EmulatorCredentialCodec;
use Throwable;

/** Creates accounts only with columns and credentials declared by one emulator. */
final class EmulatorAccountRegistrar
{
    private readonly EmulatorCredentialCodec $credentials;
    private ?bool $hasDailySignups = null;

    public function __construct(
        private readonly BaseConnection $accounts,
        private readonly BaseConnection $cms,
        private readonly CoreDefinition $emulator,
        private readonly bool $battleNet = false,
        private readonly string $battleNetScheme = 'sph',
        ?EmulatorCredentialCodec $credentials = null,
        private readonly BattleNetCredentialCodec $battleNetCredentials =
            new BattleNetCredentialCodec(),
    ) {
        $definition = $emulator->accountCredentials
            ?? throw new \InvalidArgumentException(
                'The configured emulator cannot create native account credentials.',
            );
        $this->credentials = $credentials
            ?? new EmulatorCredentialCodec($definition);
    }

    public function usernameAvailable(string $username): bool
    {
        return !$this->exists(
            $this->emulator->column('account', 'username'),
            strtoupper($username),
        );
    }

    public function emailAvailable(string $email): bool
    {
        if (!$this->emulator->hasColumn('account', 'email')) {
            return false;
        }

        return !$this->exists(
            $this->emulator->column('account', 'email'),
            strtolower($email),
        );
    }

    public function create(
        string $username,
        string $email,
        string $password,
        string $ipAddress,
        int $expansion,
    ): ?int {
        $username = strtoupper($username);
        $email = strtolower($email);
        $ipAddress = filter_var($ipAddress, FILTER_VALIDATE_IP) !== false
            ? $ipAddress
            : '0.0.0.0';

        try {
            $this->accounts->transBegin();
            if (!$this->usernameAvailable($username) || !$this->emailAvailable($email)) {
                $this->accounts->transRollback();

                return null;
            }

            $table = $this->emulator->table('account');
            $values = $this->credentials->create($username, $password);
            $values[$this->emulator->column('account', 'username')] = $username;
            $values[$this->emulator->column('account', 'email')] = $email;
            if ($this->emulator->hasColumn('account', 'registration_email')) {
                $registrationEmail = $this->emulator->column('account', 'registration_email');
                if ($this->accounts->fieldExists($registrationEmail, $table)) {
                    $values[$registrationEmail] = $email;
                }
            }
            if ($this->emulator->hasColumn('account', 'expansion')) {
                $values[$this->emulator->column('account', 'expansion')] = $expansion;
            }
            if ($this->emulator->hasColumn('account', 'joindate')) {
                $values[$this->emulator->column('account', 'joindate')] = gmdate('Y-m-d H:i:s');
            }
            if ($this->emulator->hasColumn('account', 'last_ip')) {
                $lastIp = $this->emulator->column('account', 'last_ip');
                $values[$lastIp] = $this->fitAccountIp($table, $lastIp, $ipAddress);
            }

            if (!$this->accounts->table($table)->insert($values)) {
                $this->accounts->transRollback();

                return null;
            }
            $accountId = (int) $this->accounts->insertID();
            if (
                $accountId <= 0
                || !$this->recordCmangosLogon($accountId, $ipAddress)
                || !$this->recordBattleNetAccount(
                    $accountId,
                    $email,
                    $password,
                    $ipAddress,
                )
            ) {
                $this->accounts->transRollback();

                return null;
            }

            $this->accounts->transCommit();
            if ($this->accounts->transStatus() === false) {
                return null;
            }

            $this->incrementDailySignups();

            return $accountId;
        } catch (Throwable) {
            $this->accounts->transRollback();
            log_message(
                'error',
                'Account creation failed for emulator {emulator}.',
                ['emulator' => $this->emulator->slug],
            );

            return null;
        }
    }

    private function fitAccountIp(string $table, string $column, string $ipAddress): string
    {
        if (strlen($ipAddress) > 15) {
            foreach ($this->accounts->getFieldData($table) as $field) {
                if ($field->name === $column && (int) ($field->max_length ?? 0) > 0
                    && strlen($ipAddress) > (int) $field->max_length) {
                    // Legacy IPv4-only schemas cannot store an IPv6 address.
                    return '0.0.0.0';
                }
            }
        }

        return $ipAddress;
    }

    private function exists(string $column, string $value): bool
    {
        try {
            return $this->accounts
                ->table($this->emulator->table('account'))
                ->where($column, $value)
                ->limit(1)
                ->countAllResults() > 0;
        } catch (Throwable) {
            return true;
        }
    }

    private function recordCmangosLogon(int $accountId, string $ipAddress): bool
    {
        if (!$this->emulator->hasTable('account_logons')) {
            return true;
        }

        return $this->accounts
            ->table($this->emulator->table('account_logons'))
            ->insert([
                $this->emulator->column('account_logons', 'accountId') => $accountId,
                $this->emulator->column('account_logons', 'last_ip') => $ipAddress,
                $this->emulator->column('account_logons', 'last_login') => gmdate('Y-m-d H:i:s'),
                $this->emulator->column('account_logons', 'loginSource') => 0,
            ]);
    }

    private function recordBattleNetAccount(
        int $accountId,
        string $email,
        string $password,
        string $ipAddress,
    ): bool {
        if (!$this->battleNet) {
            return true;
        }
        if (
            !$this->emulator->hasTable('battlenet_accounts')
            || !$this->emulator->hasColumn('account', 'battlenet_account')
            || !$this->emulator->hasColumn('account', 'battlenet_index')
        ) {
            return false;
        }

        $credentials = $this->battleNetCredentials->create(
            $this->battleNetScheme,
            $email,
            $password,
        );
        $values = [
            $this->emulator->column('battlenet_accounts', 'email') => strtoupper($email),
            $this->emulator->column('battlenet_accounts', 'last_ip') => $ipAddress,
            $this->emulator->column('battlenet_accounts', 'joindate') => gmdate('Y-m-d H:i:s'),
        ];
        if ($credentials['scheme'] === 'sph') {
            $values[$this->emulator->column('battlenet_accounts', 'sha_pass_hash')]
                = $credentials['sha_pass_hash'];
        } else {
            if (
                !$this->emulator->hasColumn('battlenet_accounts', 'salt')
                || !$this->emulator->hasColumn('battlenet_accounts', 'verifier')
                || !$this->emulator->hasColumn('battlenet_accounts', 'srp_version')
            ) {
                return false;
            }
            $values[$this->emulator->column('battlenet_accounts', 'salt')]
                = $credentials['salt'];
            $values[$this->emulator->column('battlenet_accounts', 'verifier')]
                = $credentials['verifier'];
            $values[$this->emulator->column('battlenet_accounts', 'srp_version')]
                = $credentials['srp_version'];
        }

        if (!$this->accounts
            ->table($this->emulator->table('battlenet_accounts'))
            ->insert($values)) {
            return false;
        }
        // Battle.net owns its own auto-increment sequence; imported databases
        // need not have the same IDs as their linked WoW accounts.
        $battleNetId = (int) $this->accounts->insertID();
        if ($battleNetId <= 0) {
            return false;
        }

        return $this->accounts
            ->table($this->emulator->table('account'))
            ->where($this->emulator->column('account', 'id'), $accountId)
            ->update([
                $this->emulator->column('account', 'battlenet_account') => $battleNetId,
                $this->emulator->column('account', 'battlenet_index') => 1,
            ]);
    }

    private function incrementDailySignups(): void
    {
        try {
            $this->hasDailySignups ??= $this->cms->tableExists('daily_signups');
            if (!$this->hasDailySignups) {
                return;
            }

            $date = gmdate('Y-m-d');
            $builder = $this->cms->table('daily_signups');
            if ($builder->where('date', $date)->countAllResults() > 0) {
                $this->cms
                    ->table('daily_signups')
                    ->set('amount', 'amount + 1', false)
                    ->where('date', $date)
                    ->update();

                return;
            }

            $this->cms->table('daily_signups')->insert([
                'date' => $date,
                'amount' => 1,
            ]);
        } catch (Throwable) {
            log_message('warning', 'Daily signup statistics could not be updated.');
        }
    }
}
