<?php

declare(strict_types=1);

namespace Modules\Unstuck\Services;

use CodeIgniter\Database\BaseConnection;
use FusionGen\Emulators\CoreDefinition;
use FusionGen\Emulators\EmulatorRegistry;
use FusionGen\Realms\RealmCharacterDatabase;
use FusionGen\Realms\RealmConsoleClient;
use FusionGen\Realms\RealmDescriptor;
use FusionGen\Realms\RealmRegistry;
use Modules\Unstuck\Domain\UnstuckFailure;
use Modules\Unstuck\Domain\UnstuckFailureReason;
use Modules\Unstuck\Infrastructure\UnstuckConfiguration;
use Throwable;

/** Moves an owned, offline character to its emulator-specific home bind. */
final class UnstuckService
{
    private const REQUIRED_CHARACTER_COLUMNS = [
        'guid',
        'account',
        'name',
        'online',
        'position_x',
        'position_y',
        'position_z',
        'orientation',
        'map',
    ];

    public function __construct(
        private readonly BaseConnection $cms,
        private readonly RealmRegistry $realms,
        private readonly RealmCharacterDatabase $characters,
        private readonly RealmConsoleClient $console,
        private readonly UnstuckConfiguration $configuration,
    ) {
    }

    /** @return array{vp: int} */
    public function balance(int $accountId): array
    {
        if ($accountId <= 0) {
            return ['vp' => 0];
        }
        $row = $this->cms->table('account_data')
            ->select('*')
            ->where('id', $accountId)
            ->limit(1)
            ->get()
            ->getRowArray();

        return ['vp' => max(0, (int) ($row['vp'] ?? 0))];
    }

    /** @return array{character: string, realmId: int, vp: int, revived: bool} */
    public function execute(int $accountId, int $realmId, int $guid): array
    {
        if ($accountId <= 0 || $realmId <= 0 || $guid <= 0) {
            throw new UnstuckFailure(UnstuckFailureReason::InvalidRequest);
        }
        try {
            $realm = $this->realms->find($realmId);
        } catch (Throwable $exception) {
            log_message('error', 'Unstuck could not load realm metadata: {message}', [
                'message' => $exception->getMessage(),
            ]);

            throw new UnstuckFailure(UnstuckFailureReason::PersistenceFailed);
        }
        if ($realm === null) {
            throw new UnstuckFailure(UnstuckFailureReason::RealmMissing);
        }
        try {
            $definition = EmulatorRegistry::for($realm->emulator);
        } catch (Throwable) {
            throw new UnstuckFailure(UnstuckFailureReason::EmulatorUnsupported);
        }
        $this->assertSupported($definition);

        $realmDatabase = null;
        $realmCommitted = false;
        $compensated = false;
        $snapshot = null;
        try {
            if (!$this->cms->transBegin()) {
                throw new UnstuckFailure(UnstuckFailureReason::PersistenceFailed);
            }
            $points = $this->lockedPoints($accountId);
            $realmDatabase = $this->characters->connection($realm);
            if (!$realmDatabase->transBegin()) {
                throw new UnstuckFailure(UnstuckFailureReason::PersistenceFailed);
            }
            $character = $this->lockedCharacter($realmDatabase, $definition, $accountId, $guid);
            if ($character === null) {
                throw new UnstuckFailure(UnstuckFailureReason::CharacterMissing);
            }
            if ((int) $character[$definition->column('characters', 'online')] !== 0) {
                throw new UnstuckFailure(UnstuckFailureReason::CharacterOnline);
            }
            if ($points < $this->configuration->priceVotePoints) {
                throw new UnstuckFailure(UnstuckFailureReason::CannotAfford);
            }

            $snapshot = $character;
            $location = $this->homeLocation($realmDatabase, $definition, $guid);
            $this->updateCharacter($realmDatabase, $definition, $accountId, $guid, $location);
            $this->chargePoints($accountId);

            if (!$realmDatabase->transCommit()) {
                throw new UnstuckFailure(UnstuckFailureReason::PersistenceFailed);
            }
            $realmCommitted = true;
            if (!$this->cms->transCommit()) {
                $this->compensate($realm, $definition, $accountId, $guid, $snapshot);
                $compensated = true;
                throw new UnstuckFailure(UnstuckFailureReason::PersistenceFailed);
            }

            $revived = $this->revive($realm, (string) $character[$definition->column('characters', 'name')]);

            return [
                'character' => (string) $character[$definition->column('characters', 'name')],
                'realmId' => $realm->id,
                'vp' => $points - $this->configuration->priceVotePoints,
                'revived' => $revived,
            ];
        } catch (UnstuckFailure $failure) {
            if (!$realmCommitted && $realmDatabase instanceof BaseConnection) {
                $realmDatabase->transRollback();
            }
            $this->cms->transRollback();
            if ($realmCommitted && !$compensated && is_array($snapshot)) {
                $this->compensate($realm, $definition, $accountId, $guid, $snapshot);
            }

            throw $failure;
        } catch (Throwable $exception) {
            if (!$realmCommitted && $realmDatabase instanceof BaseConnection) {
                $realmDatabase->transRollback();
            }
            $this->cms->transRollback();
            if ($realmCommitted && !$compensated && is_array($snapshot)) {
                $this->compensate($realm, $definition, $accountId, $guid, $snapshot);
            }
            log_message('error', 'Unstuck transaction failed: {message}', [
                'message' => $exception->getMessage(),
            ]);

            throw new UnstuckFailure(UnstuckFailureReason::PersistenceFailed);
        }
    }

    private function lockedPoints(int $accountId): int
    {
        $row = $this->cms->query(
            'SELECT * FROM ' . $this->cms->protectIdentifiers('account_data') . ' WHERE id = ? FOR UPDATE',
            [$accountId],
        )->getRowArray();
        if (!is_array($row)) {
            throw new UnstuckFailure(UnstuckFailureReason::AccountMissing);
        }

        return max(0, (int) ($row['vp'] ?? 0));
    }

    /** @return array<string, mixed>|null */
    private function lockedCharacter(
        BaseConnection $database,
        CoreDefinition $definition,
        int $accountId,
        int $guid,
    ): ?array {
        $row = $database->query(
            'SELECT * FROM ' . $definition->table('characters')
                . ' WHERE ' . $definition->column('characters', 'guid') . ' = ?'
                . ' AND ' . $definition->column('characters', 'account') . ' = ? FOR UPDATE',
            [$guid, $accountId],
        )->getRowArray();

        return is_array($row) ? $row : null;
    }

    /** @return array{map: int, x: float, y: float, z: float, orientation: float} */
    private function homeLocation(BaseConnection $database, CoreDefinition $definition, int $guid): array
    {
        try {
            $row = $database->query($definition->query('unstuck_homebind'), [$guid])->getRowArray();
            if (
                is_array($row)
                && is_numeric($row['map'] ?? null)
                && is_numeric($row['x'] ?? null)
                && is_numeric($row['y'] ?? null)
                && is_numeric($row['z'] ?? null)
            ) {
                return [
                    'map' => max(0, (int) $row['map']),
                    'x' => (float) $row['x'],
                    'y' => (float) $row['y'],
                    'z' => (float) $row['z'],
                    'orientation' => $this->configuration->homeOrientation,
                ];
            }
        } catch (Throwable $exception) {
            log_message('warning', 'Realm home bind could not be read for unstuck: {message}', [
                'message' => $exception->getMessage(),
            ]);
        }

        throw new UnstuckFailure(UnstuckFailureReason::HomeLocationMissing);
    }

    /** @param array{map: int, x: float, y: float, z: float, orientation: float} $location */
    private function updateCharacter(
        BaseConnection $database,
        CoreDefinition $definition,
        int $accountId,
        int $guid,
        array $location,
    ): void {
        $updated = $database->table($definition->table('characters'))
            ->where($definition->column('characters', 'guid'), $guid)
            ->where($definition->column('characters', 'account'), $accountId)
            ->where($definition->column('characters', 'online'), 0)
            ->update([
                $definition->column('characters', 'position_x') => $location['x'],
                $definition->column('characters', 'position_y') => $location['y'],
                $definition->column('characters', 'position_z') => $location['z'],
                $definition->column('characters', 'orientation') => $location['orientation'],
                $definition->column('characters', 'map') => $location['map'],
            ]);
        if (!$updated) {
            throw new UnstuckFailure(UnstuckFailureReason::PersistenceFailed);
        }
    }

    private function chargePoints(int $accountId): void
    {
        $price = $this->configuration->priceVotePoints;
        if ($price === 0) {
            return;
        }
        $query = $this->cms->query(
            'UPDATE ' . $this->cms->protectIdentifiers('account_data')
                . ' SET vp = vp - ? WHERE id = ? AND vp >= ?',
            [$price, $accountId, $price],
        );
        if ($query === false || $this->cms->affectedRows() !== 1) {
            throw new UnstuckFailure(UnstuckFailureReason::CannotAfford);
        }
    }

    private function revive(RealmDescriptor $realm, string $character): bool
    {
        if (!$this->configuration->attemptRevive || !$this->console->isConfigured($realm)) {
            return false;
        }
        try {
            $this->console->sendCommand(
                $realm,
                $this->configuration->reviveCommand . ' ' . $character,
            );

            return true;
        } catch (Throwable $exception) {
            log_message('warning', 'Character was moved home but could not be revived: {message}', [
                'message' => $exception->getMessage(),
            ]);

            return false;
        }
    }

    /** @param array<string, mixed> $snapshot */
    private function compensate(
        RealmDescriptor $realm,
        CoreDefinition $definition,
        int $accountId,
        int $guid,
        array $snapshot,
    ): void {
        try {
            $database = $this->characters->connection($realm);
            $positionX = $definition->column('characters', 'position_x');
            $positionY = $definition->column('characters', 'position_y');
            $positionZ = $definition->column('characters', 'position_z');
            $orientation = $definition->column('characters', 'orientation');
            $map = $definition->column('characters', 'map');
            $restored = $database->table($definition->table('characters'))
                ->where($definition->column('characters', 'guid'), $guid)
                ->where($definition->column('characters', 'account'), $accountId)
                ->update([
                    $positionX => $snapshot[$positionX],
                    $positionY => $snapshot[$positionY],
                    $positionZ => $snapshot[$positionZ],
                    $orientation => $snapshot[$orientation],
                    $map => $snapshot[$map],
                ]);
            if (!$restored) {
                throw new \RuntimeException('Character compensation update failed.');
            }
        } catch (Throwable $exception) {
            log_message('critical', 'Unstuck compensation failed for realm {realm}, character {guid}: {message}', [
                'realm' => $realm->id,
                'guid' => $guid,
                'message' => $exception->getMessage(),
            ]);
        }
    }

    private function assertSupported(CoreDefinition $definition): void
    {
        if (!$definition->hasQuery('unstuck_homebind')) {
            throw new UnstuckFailure(UnstuckFailureReason::EmulatorUnsupported);
        }
        foreach (self::REQUIRED_CHARACTER_COLUMNS as $column) {
            if (!$definition->hasColumn('characters', $column)) {
                throw new UnstuckFailure(UnstuckFailureReason::EmulatorUnsupported);
            }
        }
    }
}
