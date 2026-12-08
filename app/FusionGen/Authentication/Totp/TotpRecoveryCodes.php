<?php

declare(strict_types=1);

namespace FusionGen\Authentication\Totp;

use CodeIgniter\Database\BaseConnection;
use FusionGen\Authentication\AccountSessionGuard;
use Throwable;

/** Generates and consumes one-time TOTP recovery codes without storing plaintext. */
final class TotpRecoveryCodes
{
    private const TABLE = 'fg_totp_recovery_codes';
    private const ALPHABET = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
    private const CODE_LENGTH = 12;

    private ?bool $available = null;

    public function __construct(
        private readonly BaseConnection $database,
        private readonly AccountSessionGuard $sessionGuard,
        private readonly string $encryptionKey,
        private readonly int $codeCount = 10,
    ) {
    }

    /** @return list<string>|null */
    public function generateAndReplace(int $accountId): ?array
    {
        if (
            $accountId <= 0
            || strlen($this->encryptionKey) < 16
            || $this->codeCount < 5
            || $this->codeCount > 20
            || !$this->isAvailable()
        ) {
            return null;
        }

        $codes = [];
        while (count($codes) < $this->codeCount) {
            $code = $this->generate();
            $codes[$code] = $code;
        }

        $realmId = $this->sessionGuard->realmId();
        $now = gmdate('Y-m-d H:i:s');
        $rows = array_map(fn (string $code): array => [
            'realm_id' => $realmId,
            'account_id' => $accountId,
            'code_hash' => $this->hash($code),
            'created_at' => $now,
            'used_at' => null,
        ], array_values($codes));

        try {
            if (!$this->database->transBegin()) {
                return null;
            }
            $this->database->table(self::TABLE)
                ->where('realm_id', $realmId)
                ->where('account_id', $accountId)
                ->delete();
            $inserted = $this->database->table(self::TABLE)->insertBatch($rows);
            if ($inserted !== count($rows)) {
                $this->database->transRollback();

                return null;
            }
            if (!$this->database->transCommit()) {
                $this->database->transRollback();

                return null;
            }

            return array_values($codes);
        } catch (Throwable $exception) {
            $this->database->transRollback();
            log_message('error', 'TOTP recovery codes could not be stored: {message}', [
                'message' => $exception->getMessage(),
            ]);

            return null;
        }
    }

    public function consume(int $accountId, string $code): bool
    {
        $normalized = $this->normalize($code);
        if (
            $accountId <= 0
            || $normalized === null
            || strlen($this->encryptionKey) < 16
            || !$this->isAvailable()
        ) {
            return false;
        }

        try {
            $updated = $this->database->table(self::TABLE)
                ->where('realm_id', $this->sessionGuard->realmId())
                ->where('account_id', $accountId)
                ->where('code_hash', $this->hash($normalized))
                ->where('used_at', null)
                ->update(['used_at' => gmdate('Y-m-d H:i:s')]);

            return $updated === true && $this->database->affectedRows() === 1;
        } catch (Throwable $exception) {
            log_message('warning', 'TOTP recovery code verification failed: {message}', [
                'message' => $exception->getMessage(),
            ]);

            return false;
        }
    }

    public function remove(int $accountId): bool
    {
        if ($accountId <= 0 || !$this->isAvailable()) {
            return false;
        }

        try {
            return $this->database->table(self::TABLE)
                ->where('realm_id', $this->sessionGuard->realmId())
                ->where('account_id', $accountId)
                ->delete();
        } catch (Throwable $exception) {
            log_message('warning', 'TOTP recovery codes could not be removed: {message}', [
                'message' => $exception->getMessage(),
            ]);

            return false;
        }
    }

    public function remaining(int $accountId): ?int
    {
        if ($accountId <= 0 || !$this->isAvailable()) {
            return null;
        }

        try {
            return $this->database->table(self::TABLE)
                ->where('realm_id', $this->sessionGuard->realmId())
                ->where('account_id', $accountId)
                ->where('used_at', null)
                ->countAllResults();
        } catch (Throwable) {
            return null;
        }
    }

    public function normalize(string $code): ?string
    {
        $normalized = strtoupper(str_replace(['-', ' '], '', trim($code)));

        return preg_match('/^[23456789ABCDEFGHJKLMNPQRSTUVWXYZ]{12}$/D', $normalized) === 1
            ? $normalized
            : null;
    }

    private function generate(): string
    {
        $raw = '';
        $maximum = strlen(self::ALPHABET) - 1;
        for ($index = 0; $index < self::CODE_LENGTH; $index++) {
            $raw .= self::ALPHABET[random_int(0, $maximum)];
        }

        return implode('-', str_split($raw, 4));
    }

    private function hash(string $code): string
    {
        $normalized = str_replace('-', '', strtoupper($code));
        $key = hash_hkdf(
            'sha256',
            $this->encryptionKey,
            32,
            'fusiongen-totp-recovery-codes',
        );

        return hash_hmac('sha256', $normalized, $key);
    }

    private function isAvailable(): bool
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
}
