<?php

declare(strict_types=1);

namespace Modules\Teleport\Services;

use CodeIgniter\Database\BaseConnection;
use FusionGen\Emulators\CoreDefinition;
use FusionGen\Emulators\EmulatorRegistry;
use FusionGen\Localization\JsonTranslations;
use FusionGen\Realms\RealmCharacterDatabase;
use FusionGen\Realms\RealmDescriptor;
use FusionGen\Realms\RealmRegistry;
use FusionGen\Wow\CharacterFaction;
use Modules\Teleport\Domain\TeleportFailure;
use Modules\Teleport\Domain\TeleportFailureReason;
use Throwable;

/** Coordinates CMS points and one emulator-specific character transaction. */
final class TeleportService
{
    public function __construct(
        private readonly BaseConnection $cms,
        private readonly RealmRegistry $realms,
        private readonly RealmCharacterDatabase $characters,
        private readonly int $maxVpCost,
        private readonly int $maxDpCost,
        private readonly int $maxGoldCost,
    ) {
    }

    /** @return array{character: string, location: string, vp: int, dp: int, gold: int, realmId: int} */
    public function execute(int $accountId, int $locationId, int $guid, string $locale = 'en'): array
    {
        if ($accountId <= 0 || $locationId <= 0 || $guid <= 0) {
            throw new TeleportFailure(TeleportFailureReason::InvalidRequest);
        }

        $realmDatabase = null;
        $realmCommitted = false;
        $compensated = false;
        $realm = null;
        $definition = null;
        $snapshot = null;
        try {
            if (!$this->cms->transBegin()) {
                throw new TeleportFailure(TeleportFailureReason::PersistenceFailed);
            }
            $location = $this->lockedLocation($locationId);
            if ($location === null) {
                throw new TeleportFailure(TeleportFailureReason::LocationMissing);
            }
            $realm = $this->realms->find((int) $location['realm']);
            if ($realm === null) {
                throw new TeleportFailure(TeleportFailureReason::LocationMissing);
            }
            $definition = EmulatorRegistry::for($realm->emulator);
            $this->assertCharacterSchema($definition);
            $points = $this->lockedPoints($accountId);

            $realmDatabase = $this->characters->connection($realm);
            if (!$realmDatabase->transBegin()) {
                throw new TeleportFailure(TeleportFailureReason::PersistenceFailed);
            }
            $character = $this->lockedCharacter($realmDatabase, $definition, $accountId, $guid);
            if ($character === null) {
                throw new TeleportFailure(TeleportFailureReason::CharacterMissing);
            }
            if ((int) $character['online'] !== 0) {
                throw new TeleportFailure(TeleportFailureReason::CharacterOnline);
            }
            if (!CharacterFaction::allows((int) $character['race'], (int) $location['required_faction'])) {
                throw new TeleportFailure(TeleportFailureReason::InvalidFaction);
            }
            if ((int) $character['level'] < (int) $location['required_level']) {
                throw new TeleportFailure(TeleportFailureReason::LevelTooLow);
            }

            $vpCost = (int) $location['vpCost'];
            $dpCost = (int) $location['dpCost'];
            $goldCost = (int) $location['goldCost'];
            $paidCurrencies = count(array_filter(
                [$vpCost, $dpCost, $goldCost],
                static fn (int $cost): bool => $cost > 0,
            ));
            if (
                $vpCost < 0
                || $dpCost < 0
                || $goldCost < 0
                || $paidCurrencies > 1
                || $vpCost > $this->maxVpCost
                || $dpCost > $this->maxDpCost
                || $goldCost > $this->maxGoldCost
            ) {
                throw new TeleportFailure(TeleportFailureReason::LocationMissing);
            }
            $copperCost = $goldCost * 10_000;
            if ($points['vp'] < $vpCost || $points['dp'] < $dpCost || (int) $character['money'] < $copperCost) {
                throw new TeleportFailure(TeleportFailureReason::CannotAfford);
            }

            $snapshot = $character;
            $this->updateCharacter(
                $realmDatabase,
                $definition,
                $accountId,
                $guid,
                $location,
                (int) $character['money'] - $copperCost,
            );
            $this->chargePoints($accountId, $vpCost, $dpCost);

            if (!$realmDatabase->transCommit()) {
                throw new TeleportFailure(TeleportFailureReason::PersistenceFailed);
            }
            $realmCommitted = true;
            if (!$this->cms->transCommit()) {
                $this->compensate($realm, $definition, $accountId, $guid, $snapshot);
                $compensated = true;
                throw new TeleportFailure(TeleportFailureReason::PersistenceFailed);
            }

            return [
                'character' => (string) $character['name'],
                'location' => JsonTranslations::value((string) $location['name'], $locale),
                'vp' => $points['vp'] - $vpCost,
                'dp' => $points['dp'] - $dpCost,
                'gold' => intdiv((int) $character['money'] - $copperCost, 10_000),
                'realmId' => $realm->id,
            ];
        } catch (TeleportFailure $failure) {
            if (!$realmCommitted && $realmDatabase instanceof BaseConnection) {
                $realmDatabase->transRollback();
            }
            $this->cms->transRollback();
            if (
                $realmCommitted
                && !$compensated
                && $realm instanceof RealmDescriptor
                && $definition instanceof CoreDefinition
                && is_array($snapshot)
            ) {
                $this->compensate($realm, $definition, $accountId, $guid, $snapshot);
            }

            throw $failure;
        } catch (Throwable $exception) {
            if (!$realmCommitted && $realmDatabase instanceof BaseConnection) {
                $realmDatabase->transRollback();
            }
            $this->cms->transRollback();
            if (
                $realmCommitted
                && !$compensated
                && $realm instanceof RealmDescriptor
                && $definition instanceof CoreDefinition
                && is_array($snapshot)
            ) {
                $this->compensate($realm, $definition, $accountId, $guid, $snapshot);
            }
            log_message('error', 'Teleport transaction failed: {message}', ['message' => $exception->getMessage()]);

            throw new TeleportFailure(TeleportFailureReason::PersistenceFailed);
        }
    }

    /** @return array<string, mixed>|null */
    private function lockedLocation(int $id): ?array
    {
        $columns = [
            'id',
            'name',
            'realm',
            'x',
            'y',
            'z',
            'orientation',
            'mapId',
            'vpCost',
            'dpCost',
            'goldCost',
            'required_faction',
            'required_level',
        ];
        $row = $this->cms->query(
            'SELECT ' . implode(', ', array_map(
                fn (string $column): string => $this->cms->protectIdentifiers($column),
                $columns,
            ))
                . ' FROM ' . $this->cms->protectIdentifiers('teleport_locations')
                . ' WHERE id = ? FOR UPDATE',
            [$id],
        )->getRowArray();

        return is_array($row) ? $row : null;
    }

    /** @return array{vp: int, dp: int} */
    private function lockedPoints(int $accountId): array
    {
        $row = $this->cms->query(
            'SELECT vp, dp FROM ' . $this->cms->protectIdentifiers('account_data') . ' WHERE id = ? FOR UPDATE',
            [$accountId],
        )->getRowArray();
        if (!is_array($row)) {
            throw new TeleportFailure(TeleportFailureReason::AccountMissing);
        }

        return ['vp' => max(0, (int) $row['vp']), 'dp' => max(0, (int) $row['dp'])];
    }

    /** @return array<string, mixed>|null */
    private function lockedCharacter(
        BaseConnection $database,
        CoreDefinition $definition,
        int $accountId,
        int $guid,
    ): ?array {
        $fields = [
            'guid',
            'account',
            'name',
            'race',
            'level',
            'online',
            'money',
            'position_x',
            'position_y',
            'position_z',
            'orientation',
            'map',
        ];
        $select = array_map(
            static fn (string $field): string => $definition->column('characters', $field) . ' AS ' . $field,
            $fields,
        );
        $row = $database->query(
            'SELECT ' . implode(', ', $select)
                . ' FROM ' . $definition->table('characters')
                . ' WHERE ' . $definition->column('characters', 'guid') . ' = ?'
                . ' AND ' . $definition->column('characters', 'account') . ' = ? FOR UPDATE',
            [$guid, $accountId],
        )->getRowArray();

        return is_array($row) ? $row : null;
    }

    /** @param array<string, mixed> $location */
    private function updateCharacter(
        BaseConnection $database,
        CoreDefinition $definition,
        int $accountId,
        int $guid,
        array $location,
        int $money,
    ): void {
        $updated = $database->table($definition->table('characters'))
            ->where($definition->column('characters', 'guid'), $guid)
            ->where($definition->column('characters', 'account'), $accountId)
            ->where($definition->column('characters', 'online'), 0)
            ->update([
                $definition->column('characters', 'money') => $money,
                $definition->column('characters', 'position_x') => (float) $location['x'],
                $definition->column('characters', 'position_y') => (float) $location['y'],
                $definition->column('characters', 'position_z') => (float) $location['z'],
                $definition->column('characters', 'orientation') => (float) $location['orientation'],
                $definition->column('characters', 'map') => (int) $location['mapId'],
            ]);
        if (!$updated) {
            throw new TeleportFailure(TeleportFailureReason::PersistenceFailed);
        }
    }

    private function chargePoints(int $accountId, int $vpCost, int $dpCost): void
    {
        if ($vpCost === 0 && $dpCost === 0) {
            return;
        }
        $query = $this->cms->query(
            'UPDATE ' . $this->cms->protectIdentifiers('account_data')
                . ' SET vp = vp - ?, dp = dp - ? WHERE id = ? AND vp >= ? AND dp >= ?',
            [$vpCost, $dpCost, $accountId, $vpCost, $dpCost],
        );
        if ($query === false || $this->cms->affectedRows() !== 1) {
            throw new TeleportFailure(TeleportFailureReason::CannotAfford);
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
            $restored = $database->table($definition->table('characters'))
                ->where($definition->column('characters', 'guid'), $guid)
                ->where($definition->column('characters', 'account'), $accountId)
                ->update([
                    $definition->column('characters', 'money') => (int) $snapshot['money'],
                    $definition->column('characters', 'position_x') => (float) $snapshot['position_x'],
                    $definition->column('characters', 'position_y') => (float) $snapshot['position_y'],
                    $definition->column('characters', 'position_z') => (float) $snapshot['position_z'],
                    $definition->column('characters', 'orientation') => (float) $snapshot['orientation'],
                    $definition->column('characters', 'map') => (int) $snapshot['map'],
                ]);
            if (!$restored) {
                throw new \RuntimeException('Character compensation update failed.');
            }
        } catch (Throwable $exception) {
            log_message('critical', 'Teleport compensation failed for realm {realm}, character {guid}: {message}', [
                'realm' => $realm->id,
                'guid' => $guid,
                'message' => $exception->getMessage(),
            ]);
        }
    }

    private function assertCharacterSchema(CoreDefinition $definition): void
    {
        $required = [
            'guid',
            'account',
            'name',
            'race',
            'level',
            'online',
            'money',
            'position_x',
            'position_y',
            'position_z',
            'orientation',
            'map',
        ];
        foreach ($required as $column) {
            if (!$definition->hasColumn('characters', $column)) {
                throw new TeleportFailure(TeleportFailureReason::EmulatorUnsupported);
            }
        }
    }

}
