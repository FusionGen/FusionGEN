<?php

declare(strict_types=1);

namespace Modules\Levelup\Services;

use CodeIgniter\Database\BaseConnection;
use FusionGen\Emulators\CoreDefinition;
use FusionGen\Emulators\EmulatorRegistry;
use FusionGen\Realms\RealmCharacterDatabase;
use FusionGen\Realms\RealmConsoleClient;
use FusionGen\Realms\RealmDescriptor;
use FusionGen\Realms\RealmRegistry;
use Modules\Levelup\Domain\LevelupFailure;
use Modules\Levelup\Domain\LevelupFailureReason;
use Modules\Levelup\Infrastructure\LevelupConfiguration;
use Throwable;

/** Purchases one server-side level plan and applies it through the core console. */
final class LevelupService
{
    private const REQUIRED_CHARACTER_COLUMNS = ['guid', 'account', 'name', 'online', 'level'];

    public function __construct(
        private readonly BaseConnection $cms,
        private readonly RealmRegistry $realms,
        private readonly RealmCharacterDatabase $characters,
        private readonly RealmConsoleClient $console,
        private readonly LevelupConfiguration $configuration,
    ) {
    }

    /** @return array{dp: int} */
    public function balance(int $accountId): array
    {
        if ($accountId <= 0) {
            return ['dp' => 0];
        }
        $row = $this->cms->table('account_data')
            ->select('*')
            ->where('id', $accountId)
            ->limit(1)
            ->get()
            ->getRowArray();

        return ['dp' => max(0, (int) ($row['dp'] ?? 0))];
    }

    /** @return array{character: string, level: int, dp: int, realmId: int} */
    public function execute(int $accountId, int $realmId, int $guid, int $targetLevel): array
    {
        if ($accountId <= 0 || $realmId <= 0 || $guid <= 0 || $targetLevel <= 0) {
            throw new LevelupFailure(LevelupFailureReason::InvalidRequest);
        }
        $realm = $this->realm($realmId);
        $definition = $this->definition($realm);
        $this->assertSupported($definition);
        $price = $this->configuration->price($targetLevel, $realm->expansion);
        if ($price === null) {
            throw new LevelupFailure(LevelupFailureReason::InvalidPlan);
        }
        if (!$this->console->isConfigured($realm)) {
            throw new LevelupFailure(LevelupFailureReason::ConsoleUnavailable);
        }

        $lock = $this->lockName($realmId, $guid);
        if (!$this->acquireLock($lock)) {
            throw new LevelupFailure(LevelupFailureReason::Busy);
        }
        try {
            $database = $this->characters->connection($realm);
            $character = $this->character($database, $definition, $accountId, $guid);
            if ($character === null) {
                throw new LevelupFailure(LevelupFailureReason::CharacterMissing);
            }
            $onlineColumn = $definition->column('characters', 'online');
            if ((int) $character[$onlineColumn] !== 0) {
                throw new LevelupFailure(LevelupFailureReason::CharacterOnline);
            }
            $levelColumn = $definition->column('characters', 'level');
            $currentLevel = (int) $character[$levelColumn];
            if ($currentLevel >= $targetLevel) {
                throw new LevelupFailure(LevelupFailureReason::LevelAlreadyReached);
            }
            $name = (string) $character[$definition->column('characters', 'name')];
            $points = $this->charge($accountId, $price);

            $deliveryFailure = null;
            try {
                $command = $definition->console->levelCommand($name, $currentLevel, $targetLevel);
                $this->console->sendCommand($realm, $command);
            } catch (Throwable $exception) {
                $deliveryFailure = $exception;
            }
            $applied = $this->commandApplied(
                $database,
                $definition,
                $accountId,
                $guid,
                $targetLevel,
            );
            if ($applied === null) {
                log_message(
                    'critical',
                    'Levelup delivery result is unknown for account {account}, realm {realm}, '
                        . 'character {guid}, target {level}; no automatic refund was issued.',
                    [
                        'account' => $accountId,
                        'realm' => $realmId,
                        'guid' => $guid,
                        'level' => $targetLevel,
                    ],
                );

                throw new LevelupFailure(LevelupFailureReason::PersistenceFailed);
            }
            if (!$applied) {
                $this->refund($accountId, $price, $deliveryFailure);

                throw new LevelupFailure(
                    $deliveryFailure === null
                        ? LevelupFailureReason::CommandNotApplied
                        : LevelupFailureReason::ConsoleUnavailable,
                );
            }

            return [
                'character' => $name,
                'level' => $targetLevel,
                'dp' => $points - $price,
                'realmId' => $realm->id,
            ];
        } catch (LevelupFailure $failure) {
            throw $failure;
        } catch (Throwable $exception) {
            log_message('error', 'Levelup operation failed: {message}', [
                'message' => $exception->getMessage(),
            ]);

            throw new LevelupFailure(LevelupFailureReason::PersistenceFailed);
        } finally {
            $this->releaseLock($lock);
        }
    }

    private function realm(int $realmId): RealmDescriptor
    {
        try {
            $realm = $this->realms->find($realmId);
        } catch (Throwable $exception) {
            log_message('error', 'Levelup could not load realm metadata: {message}', [
                'message' => $exception->getMessage(),
            ]);
            throw new LevelupFailure(LevelupFailureReason::PersistenceFailed);
        }
        if ($realm === null) {
            throw new LevelupFailure(LevelupFailureReason::RealmMissing);
        }

        return $realm;
    }

    private function definition(RealmDescriptor $realm): CoreDefinition
    {
        try {
            return EmulatorRegistry::for($realm->emulator);
        } catch (Throwable) {
            throw new LevelupFailure(LevelupFailureReason::EmulatorUnsupported);
        }
    }

    /** @return array<string, mixed>|null */
    private function character(
        BaseConnection $database,
        CoreDefinition $definition,
        int $accountId,
        int $guid,
    ): ?array {
        $row = $database->table($definition->table('characters'))
            ->select('*')
            ->where($definition->column('characters', 'guid'), $guid)
            ->where($definition->column('characters', 'account'), $accountId)
            ->limit(1)
            ->get()
            ->getRowArray();

        return is_array($row) ? $row : null;
    }

    private function charge(int $accountId, int $price): int
    {
        if (!$this->cms->transBegin()) {
            throw new LevelupFailure(LevelupFailureReason::PersistenceFailed);
        }
        try {
            $row = $this->cms->query(
                'SELECT * FROM ' . $this->cms->protectIdentifiers('account_data') . ' WHERE id = ? FOR UPDATE',
                [$accountId],
            )->getRowArray();
            if (!is_array($row)) {
                throw new LevelupFailure(LevelupFailureReason::AccountMissing);
            }
            $points = max(0, (int) ($row['dp'] ?? 0));
            if ($points < $price) {
                throw new LevelupFailure(LevelupFailureReason::CannotAfford);
            }
            if ($price > 0) {
                $query = $this->cms->query(
                    'UPDATE ' . $this->cms->protectIdentifiers('account_data')
                        . ' SET dp = dp - ? WHERE id = ? AND dp >= ?',
                    [$price, $accountId, $price],
                );
                if ($query === false || $this->cms->affectedRows() !== 1) {
                    throw new LevelupFailure(LevelupFailureReason::CannotAfford);
                }
            }
            if (!$this->cms->transCommit()) {
                throw new LevelupFailure(LevelupFailureReason::PersistenceFailed);
            }

            return $points;
        } catch (Throwable $exception) {
            $this->cms->transRollback();
            if ($exception instanceof LevelupFailure) {
                throw $exception;
            }

            throw new LevelupFailure(LevelupFailureReason::PersistenceFailed);
        }
    }

    private function refund(int $accountId, int $price, ?Throwable $cause = null): void
    {
        if ($price === 0) {
            return;
        }
        try {
            $query = $this->cms->query(
                'UPDATE ' . $this->cms->protectIdentifiers('account_data') . ' SET dp = dp + ? WHERE id = ?',
                [$price, $accountId],
            );
            if ($query === false || $this->cms->affectedRows() !== 1) {
                throw new \RuntimeException('Levelup point refund changed no account row.');
            }
        } catch (Throwable $exception) {
            log_message('critical', 'Levelup point refund failed after delivery error: {message}; cause: {cause}', [
                'message' => $exception->getMessage(),
                'cause' => $cause?->getMessage() ?? 'command verification failed',
            ]);

            throw new LevelupFailure(LevelupFailureReason::PersistenceFailed);
        }
    }

    private function commandApplied(
        BaseConnection $database,
        CoreDefinition $definition,
        int $accountId,
        int $guid,
        int $targetLevel,
    ): ?bool {
        try {
            $character = $this->character($database, $definition, $accountId, $guid);

            return is_array($character)
                && (int) $character[$definition->column('characters', 'level')] >= $targetLevel;
        } catch (Throwable $exception) {
            log_message('warning', 'Levelup command result could not be verified: {message}', [
                'message' => $exception->getMessage(),
            ]);

            return null;
        }
    }

    private function acquireLock(string $name): bool
    {
        try {
            $row = $this->cms->query(
                'SELECT GET_LOCK(?, ?) AS acquired',
                [$name, $this->configuration->lockWaitSeconds],
            )->getRowArray();
        } catch (Throwable $exception) {
            log_message('error', 'Levelup advisory lock could not be acquired: {message}', [
                'message' => $exception->getMessage(),
            ]);

            throw new LevelupFailure(LevelupFailureReason::PersistenceFailed);
        }

        return is_array($row) && (int) ($row['acquired'] ?? 0) === 1;
    }

    private function releaseLock(string $name): void
    {
        try {
            $this->cms->query('SELECT RELEASE_LOCK(?)', [$name]);
        } catch (Throwable $exception) {
            log_message('warning', 'Levelup advisory lock could not be released: {message}', [
                'message' => $exception->getMessage(),
            ]);
        }
    }

    private function lockName(int $realmId, int $guid): string
    {
        return 'fusiongen_levelup_' . $realmId . '_' . $guid;
    }

    private function assertSupported(CoreDefinition $definition): void
    {
        foreach (self::REQUIRED_CHARACTER_COLUMNS as $column) {
            if (!$definition->hasColumn('characters', $column)) {
                throw new LevelupFailure(LevelupFailureReason::EmulatorUnsupported);
            }
        }
    }
}
