<?php

namespace FusionGen\Authentication;

use CodeIgniter\Database\BaseConnection;
use FusionGen\Emulators\CoreDefinition;
use FusionGen\Emulators\EmulatorAccountDefinition;
use FusionGen\Emulators\EmulatorCredentialCodec;
use FusionGen\Identity\Principal;
use Throwable;

/** Native verifier and password writer for the authentication realm's emulator schema. */
final class EmulatorAccountCredentials implements
    CredentialVerifier,
    PasswordChanger,
    PasswordResetter
{
    public function __construct(
        private readonly BaseConnection $accounts,
        private readonly AccountProfileReader $profiles,
        private readonly CoreDefinition $emulator,
        private readonly AccountSessionGuard $sessions,
        ?EmulatorCredentialCodec $codec = null,
    ) {
        $this->definition = $emulator->accountCredentials
            ?? throw new \InvalidArgumentException(
                'The configured emulator has no native password codec.',
            );
        $this->codec = $codec ?? new EmulatorCredentialCodec($this->definition);
    }

    private readonly EmulatorAccountDefinition $definition;
    private readonly EmulatorCredentialCodec $codec;

    public function verify(string $username, string $password): ?Principal
    {
        if (
            $password === ''
            || mb_strlen($password) > $this->definition->maximumPasswordLength
        ) {
            return null;
        }

        $record = $this->record($username);
        if (
            $record === null
            || !hash_equals(
                strtolower((string) $record['username']),
                strtolower($username),
            )
        ) {
            return null;
        }

        if (!$this->matches($record, $password)) {
            return null;
        }

        return $this->profiles->principalFor(
            (int) $record['id'],
            (string) $record['username'],
        );
    }

    public function changePassword(
        int $accountId,
        string $username,
        string $currentPassword,
        string $newPassword,
    ): bool {
        if (
            $accountId <= 0
            || $username === ''
            || $newPassword === ''
            || mb_strlen($newPassword) > $this->definition->maximumPasswordLength
            || !$this->matches(
                $this->record($username, $accountId),
                $currentPassword,
            )
        ) {
            return false;
        }

        try {
            if (!$this->sessions->invalidate($accountId)) {
                return false;
            }

            $values = $this->newCredentials($username, $newPassword);

            return $this->accounts
                ->table($this->emulator->table('account'))
                ->where($this->emulator->column('account', 'id'), $accountId)
                ->where(
                    $this->emulator->column('account', 'username'),
                    $username,
                )
                ->update($values);
        } catch (Throwable) {
            return false;
        }
    }

    public function resetPassword(
        int $accountId,
        string $username,
        string $newPassword,
    ): bool {
        if (
            $accountId <= 0
            || $username === ''
            || $newPassword === ''
            || mb_strlen($newPassword) > $this->definition->maximumPasswordLength
        ) {
            return false;
        }

        try {
            if (!$this->sessions->invalidate($accountId)) {
                return false;
            }

            return $this->accounts
                ->table($this->emulator->table('account'))
                ->where($this->emulator->column('account', 'id'), $accountId)
                ->where($this->emulator->column('account', 'username'), $username)
                ->update($this->newCredentials($username, $newPassword));
        } catch (Throwable) {
            return false;
        }
    }

    /** @return array<string, mixed>|null */
    private function record(string $username, ?int $accountId = null): ?array
    {
        try {
            $query = $this->accounts
                ->table($this->emulator->table('account'))
                ->where(
                    $this->emulator->column('account', 'username'),
                    $username,
                );
            if ($accountId !== null) {
                $query->where(
                    $this->emulator->column('account', 'id'),
                    $accountId,
                );
            }

            $row = $query->limit(1)->get()->getRowArray();
            if (is_array($row)) {
                $row['id'] = $row[
                    $this->emulator->column('account', 'id')
                ] ?? null;
                $row['username'] = $row[
                    $this->emulator->column('account', 'username')
                ] ?? null;
            }
        } catch (Throwable) {
            return null;
        }

        return is_array($row)
            && (int) ($row['id'] ?? 0) > 0
            && is_string($row['username'] ?? null)
            ? $row
            : null;
    }

    /** @param array<string, mixed>|null $record */
    private function matches(?array $record, string $password): bool
    {
        if ($record === null) {
            return false;
        }

        $username = (string) ($record['username'] ?? '');
        if ($username === '') {
            return false;
        }

        return $this->codec->matches($record, $username, $password);
    }

    /** @return array<string, string> */
    private function newCredentials(string $username, string $password): array
    {
        return $this->codec->create($username, $password);
    }
}
