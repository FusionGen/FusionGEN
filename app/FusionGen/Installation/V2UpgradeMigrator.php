<?php

declare(strict_types=1);

namespace FusionGen\Installation;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\MigrationRunner;
use Config\Database;
use Config\Encryption;
use Config\Migrations;
use FusionGen\Realms\RealmCredentialCipher;
use RuntimeException;

/** All migrations receive an explicit target Forge; none may reconfigure the running installation. */
final class V2UpgradeMigrator
{
    public function __construct(private readonly BaseConnection $target, private readonly string $key)
    {
    }

    /** @return list<string> */
    public function files(): array
    {
        $files = glob(APPPATH . 'Database/Migrations/*.php') ?: [];
        sort($files);
        return $files;
    }

    public function prepare(): void
    {
        $this->target->resetDataCache();
        // v2 omitted expansion; infer only unambiguous core families, never overwrite an existing value.
        if (!$this->target->fieldExists('expansion', 'realms')) {
            $this->target->query('ALTER TABLE realms ADD expansion TINYINT UNSIGNED NOT NULL DEFAULT 2');
            $this->target->table('realms')->whereIn('emulator', ['mop_soap', 'skyfire', 'skyfire_old'])->update(['expansion' => 4]);
            $this->target->table('realms')->whereIn('emulator', ['mangos_zero', 'mangos_zero_sph_soap', 'vmangos'])->update(['expansion' => 0]);
            $this->target->table('realms')->where('emulator', 'oregoncore')->update(['expansion' => 1]);
            $this->target->resetDataCache();
        }
        // Keep exact, inert copies of legacy records before destructive normalization migrations.
        foreach (array_merge(CmsSchemaDefinition::obsoleteTables(), ['migrations', 'articles', 'pages',
            'account_data', 'menu', 'sideboxes', 'store_items', 'store_groups']) as $table) {
            if (!$this->target->tableExists($table)) {
                continue;
            }
            $archive = V2DatabaseSource::identifier('fg_v2_legacy_' . $table);
            $id = V2DatabaseSource::identifier($table);
            $this->target->query('CREATE TABLE ' . $archive . ' LIKE ' . $id);
            $this->target->query('INSERT INTO ' . $archive . ' SELECT * FROM ' . $id);
            if ($table === 'migrations') {
                $this->target->query('DROP TABLE ' . $id);
            }
        }
        $this->target->resetDataCache();
        (new MigrationRunner(new Migrations(), $this->target))->ensureTable();
        // Seed only absent tables, never execute DROP statements or overwrite existing v2 content.
        $created = [];
        foreach ((new SqlStatementReader())->fromFile(ROOTPATH . 'install/SQL/database.sql') as $sql) {
            if (preg_match('/^CREATE TABLE `([a-zA-Z0-9_]+)`/', $sql, $match)
                && !$this->target->tableExists($match[1], false)) {
                $this->target->query($sql);
                $created[$match[1]] = true;
            } elseif (preg_match('/^INSERT INTO `([a-zA-Z0-9_]+)`/', $sql, $match) && isset($created[$match[1]])) {
                // ACLs must be derived from the old grants, not fresh installer defaults.
                if ($match[1] !== 'acl_group_permissions') {
                    $this->target->query($sql);
                }
            }
        }
        $this->target->resetDataCache();
    }

    public function apply(string $path): void
    {
        if (!in_array($path, $this->files(), true)) {
            throw new RuntimeException('upgradeMigrationFailed');
        }
        require_once $path;
        preg_match('/_([A-Za-z0-9]+)\.php$/', $path, $match);
        $short = $match[1];
        $class = 'App\\Database\\Migrations\\' . $short;
        $forge = Database::forge($this->target);
        $migration = match ($short) {
            'EncryptRealmCredentials', 'EncryptRealmUsernames' => new $class($forge, $this->cipher()),
            'EncryptConnectionConfiguration' => new $class($forge, false),
            'CreateDailyVisitorStatistics' => new $class($forge, base64_decode($this->key, true)),
            'RenameModModuleToGm' => new $class($forge, false),
            'RepairOwnerGroupMembership' => new $class($forge, 0),
            default => new $class($forge),
        };
        if ($migration->getDBGroup() !== null) {
            throw new RuntimeException('upgradeMigrationFailed');
        }
        $this->target->resetDataCache();
        $migration->up();
        $this->target->resetDataCache();
        $this->target->table((new Migrations())->table)->insert([
            'version' => explode('_', basename($path), 2)[0], 'class' => $class,
            'group' => 'default', 'namespace' => 'App', 'time' => time(), 'batch' => 1,
        ]);
    }

    public function complete(): void
    {
        // Canonical columns not supplied by older incremental migrations (e.g. realm overrides).
        foreach ((new SqlStatementReader())->fromFile(ROOTPATH . 'install/SQL/database.sql') as $sql) {
            if (!preg_match('/^CREATE TABLE `([a-zA-Z0-9_]+)`/', $sql, $match)) {
                continue;
            }
            $table = $match[1];
            foreach (explode("\n", $sql) as $line) {
                if (!preg_match('/^\s*`([a-zA-Z0-9_]+)`\s+(.+?)\s*,?$/', rtrim($line, "\r,"), $field)
                    || $this->target->fieldExists($field[1], $table)) {
                    continue;
                }
                $this->target->query('ALTER TABLE ' . V2DatabaseSource::identifier($table)
                    . ' ADD COLUMN ' . V2DatabaseSource::identifier($field[1]) . ' ' . $field[2]);
                $this->target->resetDataCache();
            }
        }
        (new CmsSchemaVerifier($this->target))->verifyComplete();
    }

    public function cipher(): RealmCredentialCipher
    {
        $config = new Encryption();
        $config->key = base64_decode($this->key, true);
        $config->previousKeys = [];
        return new RealmCredentialCipher((new \CodeIgniter\Encryption\Encryption($config))->initialize($config));
    }
}
