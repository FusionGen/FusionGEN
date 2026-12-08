<?php

namespace FusionGen\Authentication\Totp;

use CodeIgniter\Database\BaseConnection;
use FusionGen\Emulators\CoreDefinition;
use RuntimeException;
use Throwable;

/** Reads and writes TOTP only in the selected core's account table. */
final class EmulatorTotpSecrets implements TotpSecretReader
{
    public function __construct(
        private readonly BaseConnection $accounts,
        private readonly CoreDefinition $core,
        private readonly EmulatorTotpSecretCodec $codec,
    ) {
    }

    public function supported(): bool
    {
        return $this->core->accountTotp !== null;
    }

    public function secret(int $accountId): ?string
    {
        $definition = $this->core->accountTotp;
        if ($definition === null) {
            return null;
        }

        try {
            $row = $this->accounts
                ->table($this->core->table('account'))
                ->where($this->core->column('account', 'id'), $accountId)
                ->limit(1)
                ->get()
                ->getRowArray();
        } catch (Throwable $exception) {
            throw new RuntimeException('The emulator TOTP field is unavailable.', 0, $exception);
        }
        if (!is_array($row)) {
            throw new RuntimeException('The emulator account is unavailable.');
        }
        $stored = $row[$definition->column] ?? null;
        if ($stored === null || $stored === '') {
            return null;
        }
        if (!is_string($stored)) {
            throw new RuntimeException('The emulator TOTP field is invalid.');
        }

        return $this->codec->decode($stored, $definition);
    }

    public function save(int $accountId, string $secret): bool
    {
        $definition = $this->core->accountTotp;
        if ($definition === null || $accountId <= 0) {
            return false;
        }

        try {
            return $this->accounts
                ->table($this->core->table('account'))
                ->where($this->core->column('account', 'id'), $accountId)
                ->update([
                    $definition->column => $this->codec->encode(
                        $secret,
                        $definition,
                    ),
                ]);
        } catch (Throwable) {
            return false;
        }
    }

    public function remove(int $accountId): bool
    {
        $definition = $this->core->accountTotp;
        if ($definition === null || $accountId <= 0) {
            return false;
        }

        try {
            return $this->accounts
                ->table($this->core->table('account'))
                ->where($this->core->column('account', 'id'), $accountId)
                ->update([$definition->column => '']);
        } catch (Throwable) {
            return false;
        }
    }
}
