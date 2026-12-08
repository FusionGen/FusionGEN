<?php

declare(strict_types=1);

namespace FusionGen\Installation;

use CodeIgniter\Database\BaseConnection;
use Config\Database;
use RuntimeException;
use Throwable;

/** Private, bounded installer job. A lost/uncertain write fails closed instead of replaying rows. */
final class V2UpgradeJob
{
    private const MARKER = 'fg_v2_upgrade_state';

    public function __construct(private readonly string $directory)
    {
        if (!is_dir($directory) && !mkdir($directory, 0700, true)) {
            throw new RuntimeException('upgradeStateFailed');
        }
        if (is_link($directory)) {
            throw new RuntimeException('upgradeStateFailed');
        }
    }

    private function path(string $id): string
    {
        if (!preg_match('/^[a-f0-9]{64}$/D', $id)) {
            throw new RuntimeException('upgradeStateFailed');
        }
        return $this->directory . DIRECTORY_SEPARATOR . $id . '.json';
    }

    public static function connect(array $configuration, bool $debug = false): BaseConnection
    {
        $database = Database::connect(array_replace((new Database())->default, $configuration, [
            'DSN' => '', 'DBDriver' => 'MySQLi', 'DBPrefix' => '', 'pConnect' => false,
            'failover' => [], 'numberNative' => false, 'saveQueries' => false,
            'DBDebug' => $debug, 'strictOn' => true, 'charset' => 'utf8mb4', 'DBCollat' => 'utf8mb4_unicode_ci',
        ]), false);
        $database->query("SET SESSION sql_mode = CONCAT(@@sql_mode, ',NO_AUTO_VALUE_ON_ZERO')");
        $database->query("SET SESSION time_zone = '+00:00'");
        return $database;
    }

    public function start(array $sourceConfig, array $targetConfig, array $accountConfig): string
    {
        $source = new V2DatabaseSource(self::connect($sourceConfig));
        $target = self::connect($targetConfig, true);
        try {
            $name = strtolower((string) $target->query('SELECT DATABASE() AS name')->getRowArray()['name']);
            // Conservatively reject matching names even on different hosts: aliases cannot bypass this check.
            if (in_array($name, array_merge($source->protectedDatabaseNames(), [strtolower($accountConfig['database']),
                'mysql', 'sys', 'information_schema', 'performance_schema']), true)) {
                throw new RuntimeException('upgradeSameDatabase');
            }
            if ($target->query('SHOW FULL TABLES')->getResultArray() !== []) {
                throw new RuntimeException('upgradeTargetNotEmpty');
            }
            $tables = $source->inventory();
            $id = bin2hex(random_bytes(32));
            $state = ['created' => time(), 'phase' => 'copy', 'index' => 0, 'offset' => 0,
                'digest' => str_repeat('0', 64), 'pending' => false, 'tables' => $tables, 'copies' => [],
                'source' => $sourceConfig, 'target' => $targetConfig, 'account' => $accountConfig,
                'key' => base64_encode(random_bytes(32)), 'balances' => str_repeat('0', 64), 'error' => ''];
            $this->save($id, $state);
            $target->query('CREATE TABLE `' . self::MARKER . '` (`job` char(64) NOT NULL PRIMARY KEY) ENGINE=InnoDB');
            $target->table(self::MARKER)->insert(['job' => $id]);
            return $id;
        } finally {
            $target->close();
        }
    }

    private function save(string $id, array $state): void
    {
        $path = $this->path($id);
        if (is_link($path)) {
            throw new RuntimeException('upgradeStateFailed');
        }
        $temp = tempnam($this->directory, 'state-');
        if ($temp === false) {
            throw new RuntimeException('upgradeStateFailed');
        }
        @chmod($temp, 0600);
        if (file_put_contents($temp, json_encode($state, JSON_THROW_ON_ERROR), LOCK_EX) === false
            || !rename($temp, $path)) {
            @unlink($temp);
            throw new RuntimeException('upgradeStateFailed');
        }
    }

    private function read(string $id): array
    {
        $path = $this->path($id);
        if (is_link($path) || !is_file($path)) {
            throw new RuntimeException('upgradeStateFailed');
        }
        $state = json_decode((string) file_get_contents($path), true, 64, JSON_THROW_ON_ERROR);
        if (!is_array($state)) {
            throw new RuntimeException('upgradeStateFailed');
        }
        if (time() - $state['created'] > 86400) {
            unset($state['source'], $state['target'], $state['account'], $state['key']);
            $this->save($id, $state);
            throw new RuntimeException('upgradeExpired');
        }
        return $state;
    }

    /** Order-independent content digest: SHA256 per row, XOR accumulation plus an exact row count. */
    private static function digest(string $digest, array $rows): string
    {
        $binary = hex2bin($digest);
        foreach ($rows as $row) {
            $values = array_map(static fn ($value) => $value === null ? null : base64_encode((string) $value), array_values($row));
            $binary ^= hash('sha256', json_encode($values, JSON_THROW_ON_ERROR), true);
        }
        return bin2hex($binary);
    }

    public function advance(string $id): array
    {
        $lock = fopen($this->path($id) . '.lock', 'c');
        if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
            if (is_resource($lock)) fclose($lock);
            throw new RuntimeException('upgradeBusy');
        }
        @chmod($this->path($id) . '.lock', 0600);
        try {
            $state = $this->read($id);
            if (in_array($state['phase'], ['ready', 'activated', 'failed'], true)) {
                return $this->report($id);
            }
            if ($state['pending']) {
                $state['phase'] = 'failed';
                $state['error'] = 'upgradeInterrupted';
                unset($state['source'], $state['target'], $state['account'], $state['key']);
                $this->save($id, $state);
                return $this->report($id);
            }
            $state['pending'] = true;
            $this->save($id, $state);
            $target = self::connect($state['target'], true);
            try {
                $marker = $target->table(self::MARKER)->get()->getRowArray();
                if (!hash_equals($id, (string) ($marker['job'] ?? ''))) {
                    throw new RuntimeException('upgradeTargetChanged');
                }
                $deadline = microtime(true) + 2.0;
                $steps = 0;
                do {
                    $this->step($state, $target);
                    $state['pending'] = false;
                    $this->save($id, $state);
                    if (in_array($state['phase'], ['ready', 'activated'], true)) break;
                    if (++$steps >= 40 || microtime(true) >= $deadline) break;
                    $state['pending'] = true;
                    $this->save($id, $state);
                } while (true);
            } catch (Throwable $exception) {
                // Never expose SQL, credentials, rows, driver messages or stack traces to the installer.
                $failedPhase = $state['phase'];
                $state['phase'] = 'failed';
                $message = $exception->getMessage();
                $state['error'] = preg_match('/^upgrade[A-Za-z]+$/D', $message) ? $message : 'upgradeMigrationFailed';
                log_message('error', 'v2 upgrade {job} stopped during {phase}; exception type {type}', [
                    'job' => substr($id, 0, 12), 'phase' => $failedPhase, 'type' => $exception::class,
                ]);
                unset($state['source'], $state['target'], $state['account'], $state['key']);
            } finally {
                $target->close();
            }
            $this->save($id, $state);
            return $this->report($id);
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    private function step(array &$state, BaseConnection $target): void
    {
        $names = array_keys($state['tables']);
        if (in_array($state['phase'], ['copy', 'verifySource', 'verifyTarget'], true)) {
            if ($state['index'] >= count($names)) {
                if ($state['phase'] === 'verifySource') {
                    $source = new V2DatabaseSource(self::connect($state['source']));
                    if ($source->inventory() !== $state['tables']) throw new RuntimeException('upgradeSourceChanged');
                }
                $state['phase'] = match ($state['phase']) {
                    'copy' => 'verifySource', 'verifySource' => 'verifyTarget', default => 'prepare',
                };
                $state['index'] = 0;
                return;
            }
            $table = $names[$state['index']];
            $info = $state['tables'][$table];
            if ($state['phase'] === 'copy' && $state['offset'] === 0) {
                $target->query($info['sql']);
            }
            $source = null;
            if ($state['phase'] === 'verifyTarget') {
                $rows = $target->query('SELECT * FROM ' . V2DatabaseSource::identifier($table)
                    . ' LIMIT 1000 OFFSET ' . (int) $state['offset'])->getResultArray();
            } else {
                $source = new V2DatabaseSource(self::connect($state['source']));
                $rows = $source->rows($table, $state['offset']);
            }
            if ($state['phase'] === 'copy' && $rows !== []) {
                $inserts = $rows;
                foreach ($inserts as &$insert) {
                    foreach ($info['bits'] as $field) {
                        if ($insert[$field] !== null) {
                            $insert[$field] = new \CodeIgniter\Database\RawSql('CAST(' . $target->escape((string) $insert[$field]) . ' AS UNSIGNED)');
                        }
                    }
                }
                unset($insert);
                if ($target->table($table)->insertBatch($inserts, null, 50) !== count($rows)) {
                    throw new RuntimeException('upgradeCopyFailed');
                }
                if ($table === 'account_data') {
                    $balances = array_map(static fn ($row) => array_intersect_key($row, array_flip(['id', 'vp', 'dp'])), $rows);
                    $state['balances'] = self::digest($state['balances'], $balances);
                }
            }
            $state['digest'] = self::digest($state['digest'], $rows);
            $state['offset'] += count($rows);
            if (count($rows) < 1000) {
                $result = ['count' => $state['offset'], 'digest' => $state['digest']];
                if ($state['phase'] === 'copy') {
                    if ($result['count'] !== $info['count']) throw new RuntimeException('upgradeSourceChanged');
                    $state['copies'][$table] = $result;
                } elseif ($result !== $state['copies'][$table]) {
                    throw new RuntimeException($state['phase'] === 'verifySource' ? 'upgradeSourceChanged' : 'upgradeCopyFailed');
                }
                $state['offset'] = 0;
                $state['digest'] = str_repeat('0', 64);
                $state['index']++;
            }
            return;
        }
        $migrator = new V2UpgradeMigrator($target, $state['key']);
        if ($state['phase'] === 'prepare') {
            $migrator->prepare();
            $state['phase'] = 'migrate';
            $state['index'] = 0;
        } elseif ($state['phase'] === 'migrate') {
            $files = $migrator->files();
            if ($state['index'] < count($files)) {
                $migrator->apply($files[$state['index']++]);
            } else {
                $migrator->complete();
                $state['phase'] = 'balances';
                $state['offset'] = 0;
                $state['digest'] = str_repeat('0', 64);
            }
        } elseif ($state['phase'] === 'balances') {
            // Same source-column ordering as the snapshot digest, never re-credit imported payments.
            $columns = array_values(array_intersect($state['tables']['account_data']['columns'], ['id', 'vp', 'dp']));
            $rows = $target->table('account_data')->select($columns)->limit(250, $state['offset'])->get()->getResultArray();
            $state['digest'] = self::digest($state['digest'], $rows);
            $state['offset'] += count($rows);
            if (count($rows) < 250) {
                if (!hash_equals($state['balances'], $state['digest'])
                    || $state['offset'] !== $state['tables']['account_data']['count']) {
                    throw new RuntimeException('upgradeBalanceMismatch');
                }
                $state['phase'] = 'ready';
                $state['index'] = count($state['tables']);
            }
        }
    }

    /** Public progress contains no connection settings or encryption key. */
    public function report(string $id): array
    {
        $state = $this->read($id);
        $files = glob(APPPATH . 'Database/Migrations/*.php') ?: [];
        sort($files);
        $migrating = $state['phase'] === 'migrate';
        return ['phase' => $state['phase'], 'index' => $state['index'], 'total' => $migrating ? count($files) : count($state['tables']),
            'rows' => array_sum(array_column($state['copies'], 'count')), 'error' => $state['error'],
            'table' => $migrating ? basename($files[$state['index']] ?? '') : (array_keys($state['tables'])[$state['index']] ?? '')];
    }

    public function activate(string $id, ConnectionConfigurationWriter $writer): void
    {
        $state = $this->read($id);
        if ($state['phase'] !== 'ready') {
            throw new RuntimeException('upgradeNotReady');
        }
        $target = self::connect($state['target'], true);
        try {
            $marker = $target->table(self::MARKER)->get()->getRowArray();
            if (!hash_equals($id, (string) ($marker['job'] ?? ''))) throw new RuntimeException('upgradeTargetChanged');
            $target->resetDataCache();
            (new CmsSchemaVerifier($target))->verifyComplete();
            $writer->write($state['target'], $state['account'], $state['key']);
            $state['phase'] = 'activated';
            // Forget source credentials immediately after cutover; retain only a private verification report.
            unset($state['source'], $state['target'], $state['account'], $state['key']);
            $this->save($id, $state);
        } finally {
            $target->close();
        }
    }
}
