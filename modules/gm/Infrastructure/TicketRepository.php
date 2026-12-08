<?php

declare(strict_types=1);

namespace Modules\Gm\Infrastructure;

use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Database\BaseConnection;
use FusionGen\Emulators\CoreDefinition;
use FusionGen\Emulators\EmulatorRegistry;
use FusionGen\Realms\RealmCharacterDatabase;
use FusionGen\Realms\RealmDescriptor;
use RuntimeException;
use Throwable;

/** Reads and mutates tickets through each realm's own emulator definition. */
final class TicketRepository
{
    private const REQUIRED_TICKET_COLUMNS = [
        'ticketId',
        'guid',
        'message',
        'createTime',
    ];

    public function __construct(private readonly RealmCharacterDatabase $databases)
    {
    }

    public function supported(RealmDescriptor $realm): bool
    {
        $definition = EmulatorRegistry::for($realm->emulator);
        if (!$definition->hasTable('gm_tickets')) {
            return false;
        }
        foreach (self::REQUIRED_TICKET_COLUMNS as $column) {
            if (!$definition->hasColumn('gm_tickets', $column)) {
                return false;
            }
        }

        return true;
    }

    /** @return list<array<string, mixed>> */
    public function open(RealmDescriptor $realm, int $limit): array
    {
        if (!$this->supported($realm)) {
            return [];
        }

        try {
            $definition = EmulatorRegistry::for($realm->emulator);
            $builder = $this->databases->connection($realm)
                ->table($definition->table('gm_tickets'))
                ->select($this->ticketSelect($definition));
            if ($definition->hasColumn('gm_tickets', 'completed')) {
                $builder->where($definition->column('gm_tickets', 'completed'), 0);
            }
            if ($definition->hasColumn('gm_tickets', 'closedBy')) {
                $builder->where($definition->column('gm_tickets', 'closedBy'), 0);
            }

            return $builder
                ->orderBy($definition->column('gm_tickets', 'createTime'), 'DESC')
                ->limit(max(10, min($limit, 5000)))
                ->get()
                ->getResultArray();
        } catch (Throwable $exception) {
            throw new RuntimeException('Realm ticket data is unavailable.', 0, $exception);
        }
    }

    public function openCount(RealmDescriptor $realm): int
    {
        if (!$this->supported($realm)) {
            return 0;
        }

        try {
            $definition = EmulatorRegistry::for($realm->emulator);
            $builder = $this->databases->connection($realm)
                ->table($definition->table('gm_tickets'));
            if ($definition->hasColumn('gm_tickets', 'completed')) {
                $builder->where($definition->column('gm_tickets', 'completed'), 0);
            }
            if ($definition->hasColumn('gm_tickets', 'closedBy')) {
                $builder->where($definition->column('gm_tickets', 'closedBy'), 0);
            }

            return $builder->countAllResults();
        } catch (Throwable $exception) {
            throw new RuntimeException('Realm ticket data is unavailable.', 0, $exception);
        }
    }

    /** @return array<string, mixed>|null */
    public function find(RealmDescriptor $realm, int $ticketId): ?array
    {
        if ($ticketId <= 0 || !$this->supported($realm)) {
            return null;
        }

        try {
            $definition = EmulatorRegistry::for($realm->emulator);
            $builder = $this->databases->connection($realm)
                ->table($definition->table('gm_tickets'))
                ->select($this->ticketSelect($definition))
                ->where($definition->column('gm_tickets', 'ticketId'), $ticketId);
            $this->onlyOpen($builder, $definition);
            $row = $builder
                ->limit(1)
                ->get()
                ->getRowArray();

            return is_array($row) ? $row : null;
        } catch (Throwable $exception) {
            throw new RuntimeException('Realm ticket data is unavailable.', 0, $exception);
        }
    }

    /** @return array<string, mixed>|null */
    public function character(RealmDescriptor $realm, int $guid): ?array
    {
        try {
            $definition = EmulatorRegistry::for($realm->emulator);
            $fields = ['guid', 'account', 'name', 'race', 'class', 'gender', 'level', 'online'];
            foreach ($fields as $field) {
                if (!$definition->hasColumn('characters', $field)) {
                    return null;
                }
            }
            $select = array_map(
                static fn (string $field): string => $definition->column('characters', $field) . ' AS ' . $field,
                $fields,
            );
            $row = $this->databases->connection($realm)
                ->table($definition->table('characters'))
                ->select($select)
                ->where($definition->column('characters', 'guid'), $guid)
                ->limit(1)
                ->get()
                ->getRowArray();

            return is_array($row) ? $row : null;
        } catch (Throwable $exception) {
            throw new RuntimeException('Realm character data is unavailable.', 0, $exception);
        }
    }

    /** @param list<int> $guids @return array<int, string> */
    public function characterNames(RealmDescriptor $realm, array $guids): array
    {
        $guids = array_values(array_unique(array_filter($guids, static fn (int $guid): bool => $guid > 0)));
        if ($guids === []) {
            return [];
        }

        try {
            $definition = EmulatorRegistry::for($realm->emulator);
            $guidColumn = $definition->column('characters', 'guid');
            $nameColumn = $definition->column('characters', 'name');
            $rows = $this->databases->connection($realm)
                ->table($definition->table('characters'))
                ->select([$guidColumn . ' AS guid', $nameColumn . ' AS name'])
                ->whereIn($guidColumn, $guids)
                ->get()
                ->getResultArray();
        } catch (Throwable) {
            return [];
        }

        $names = [];
        foreach ($rows as $row) {
            $names[(int) $row['guid']] = (string) $row['name'];
        }

        return $names;
    }

    /** @return array{guid: int, name: string}|null */
    public function characterByName(RealmDescriptor $realm, string $name): ?array
    {
        try {
            $definition = EmulatorRegistry::for($realm->emulator);
            $guidColumn = $definition->column('characters', 'guid');
            $nameColumn = $definition->column('characters', 'name');
            $row = $this->databases->connection($realm)
                ->table($definition->table('characters'))
                ->select([$guidColumn . ' AS guid', $nameColumn . ' AS name'])
                ->where($nameColumn, $name)
                ->limit(1)
                ->get()
                ->getRowArray();
        } catch (Throwable $exception) {
            throw new RuntimeException('Realm character data is unavailable.', 0, $exception);
        }

        return is_array($row) && (int) ($row['guid'] ?? 0) > 0
            ? ['guid' => (int) $row['guid'], 'name' => (string) $row['name']]
            : null;
    }

    public function close(RealmDescriptor $realm, int $ticketId, int $guid): void
    {
        $operation = function (
            BaseConnection $database,
            CoreDefinition $definition,
        ) use ($ticketId, $guid): void {
            $builder = $database->table($definition->table('gm_tickets'))
                ->where($definition->column('gm_tickets', 'ticketId'), $ticketId)
                ->where($definition->column('gm_tickets', 'guid'), $guid);
            $this->onlyOpen($builder, $definition);
            if ($definition->hasColumn('gm_tickets', 'completed')) {
                $builder->set($definition->column('gm_tickets', 'completed'), 1);
                if ($definition->hasColumn('gm_tickets', 'closedBy')) {
                    $builder->set($definition->column('gm_tickets', 'closedBy'), $guid);
                }
                $changed = $builder->update();

                if (!$changed || $database->affectedRows() !== 1) {
                    throw new RuntimeException('The ticket is no longer open.');
                }

                return;
            }
            $deleted = $builder->delete();
            if (!$deleted || $database->affectedRows() !== 1) {
                throw new RuntimeException('The ticket is no longer open.');
            }
        };
        $this->write($realm, $operation);
    }

    /** @param array{x: float, y: float, z: float, orientation: float, map: int} $location */
    public function teleport(
        RealmDescriptor $realm,
        int $ticketId,
        int $guid,
        array $location,
    ): void
    {
        $operation = function (
            BaseConnection $database,
            CoreDefinition $definition,
        ) use ($ticketId, $guid, $location): void {
            foreach (['position_x', 'position_y', 'position_z', 'orientation', 'map', 'online'] as $field) {
                if (!$definition->hasColumn('characters', $field)) {
                    throw new RuntimeException('This emulator does not define an unstuck location schema.');
                }
            }
            $ticket = $database->table($definition->table('gm_tickets'))
                ->where($definition->column('gm_tickets', 'ticketId'), $ticketId)
                ->where($definition->column('gm_tickets', 'guid'), $guid);
            $this->onlyOpen($ticket, $definition);
            if ($ticket->countAllResults() !== 1) {
                throw new RuntimeException('The ticket is no longer open.');
            }

            $updated = $database->table($definition->table('characters'))
                ->where($definition->column('characters', 'guid'), $guid)
                ->where($definition->column('characters', 'online'), 0)
                ->update([
                    $definition->column('characters', 'position_x') => $location['x'],
                    $definition->column('characters', 'position_y') => $location['y'],
                    $definition->column('characters', 'position_z') => $location['z'],
                    $definition->column('characters', 'orientation') => $location['orientation'],
                    $definition->column('characters', 'map') => $location['map'],
                ]);
            if (!$updated || $database->affectedRows() !== 1) {
                throw new RuntimeException('The ticket character is no longer eligible for unstuck.');
            }
        };
        $this->write($realm, $operation);
    }

    /** @return list<string> */
    private function ticketSelect(CoreDefinition $definition): array
    {
        $fields = self::REQUIRED_TICKET_COLUMNS;
        if ($definition->hasColumn('gm_tickets', 'name')) {
            $fields[] = 'name';
        }

        return array_map(
            static fn (string $field): string => $definition->column('gm_tickets', $field) . ' AS ' . $field,
            $fields,
        );
    }

    private function write(RealmDescriptor $realm, callable $operation): void
    {
        if (!$this->supported($realm)) {
            throw new RuntimeException('This emulator does not support realm tickets.');
        }
        $database = null;
        try {
            $database = $this->databases->connection($realm);
            $database->transException(true)->transStart();
            $operation($database, EmulatorRegistry::for($realm->emulator));
            if (!$database->transComplete()) {
                throw new RuntimeException('The moderation transaction could not be committed.');
            }
        } catch (Throwable $exception) {
            if ($database instanceof BaseConnection) {
                $database->transRollback();
            }
            if ($exception instanceof RuntimeException) {
                throw $exception;
            }
            throw new RuntimeException('The realm database rejected the moderation change.', 0, $exception);
        }
    }

    private function onlyOpen(BaseBuilder $builder, CoreDefinition $definition): void
    {
        if ($definition->hasColumn('gm_tickets', 'completed')) {
            $builder->where($definition->column('gm_tickets', 'completed'), 0);
        }
        if ($definition->hasColumn('gm_tickets', 'closedBy')) {
            $builder->where($definition->column('gm_tickets', 'closedBy'), 0);
        }
    }
}
