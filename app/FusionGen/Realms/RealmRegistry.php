<?php

namespace FusionGen\Realms;

use CodeIgniter\Cache\CacheInterface;
use CodeIgniter\Database\BaseConnection;
use FusionGen\Emulators\EmulatorRegistry;
use InvalidArgumentException;

/** Reads the existing CMS `realms` table without a CI3 runtime dependency. */
final class RealmRegistry
{
    private const CACHE_KEY = 'realm_descriptor_rows';
    private const CACHE_TTL = 300;

    /** @var list<RealmDescriptor>|null */
    private ?array $realms = null;

    public function __construct(
        private readonly BaseConnection $database,
        private readonly CacheInterface $cache,
    ) {
    }

    /** @return list<RealmDescriptor> */
    public function all(): array
    {
        if ($this->realms !== null) {
            return $this->realms;
        }

        $rows = $this->cache->get(self::CACHE_KEY);
        if (!is_array($rows)) {
            $rows = $this->database->table('realms')
                ->select('*')
                ->orderBy('id', 'ASC')
                ->get()
                ->getResultArray();
            $rows = array_map(
                static fn (array $row): array => [
                    'id' => $row['id'] ?? null,
                    'realmName' => $row['realmName'] ?? null,
                    'emulator' => $row['emulator'] ?? null,
                    'expansion' => $row['expansion'] ?? null,
                ],
                $rows,
            );
            $this->cache->save(self::CACHE_KEY, $rows, self::CACHE_TTL);
        }

        $realms = [];
        foreach (array_filter($rows, 'is_array') as $row) {
            $realm = $this->fromRow($row);
            if ($realm !== null) {
                $realms[] = $realm;
            }
        }

        return $this->realms = $realms;
    }

    /**
     * Selects the configured authentication realm. A zero ID retains the
     * legacy first-realm choice while still preserving all realm records.
     */
    public function authenticationRealm(int $realmId = 0): ?RealmDescriptor
    {
        return $realmId > 0 ? $this->find($realmId) : ($this->all()[0] ?? null);
    }

    public function find(int $realmId): ?RealmDescriptor
    {
        if ($realmId <= 0) {
            return null;
        }

        foreach ($this->all() as $realm) {
            if ($realm->id === $realmId) {
                return $realm;
            }
        }

        return null;
    }

    /** @param array<string, mixed> $row */
    private function fromRow(array $row): ?RealmDescriptor
    {
        $id = (int) ($row['id'] ?? 0);
        $name = is_string($row['realmName'] ?? null) ? trim($row['realmName']) : '';
        $emulator = is_string($row['emulator'] ?? null) ? trim($row['emulator']) : '';
        $expansion = is_numeric($row['expansion'] ?? null) ? (int) $row['expansion'] : 2;

        if ($id <= 0 || $name === '' || $emulator === '' || $expansion < 0 || $expansion > 11) {
            return null;
        }

        try {
            EmulatorRegistry::for($emulator);
        } catch (InvalidArgumentException) {
            return null;
        }

        return new RealmDescriptor($id, $name, $emulator, $expansion);
    }
}
