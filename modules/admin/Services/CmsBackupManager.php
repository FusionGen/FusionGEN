<?php

declare(strict_types=1);

namespace Modules\Admin\Services;

use CodeIgniter\Database\BaseConnection;
use FusionGen\Installation\SqlStatementReader;
use RuntimeException;

/** Creates and restores only signed CMS dumps inside WRITEPATH/backups. */
final class CmsBackupManager
{
    private const MAX_RESTORE_BYTES = 104_857_600;

    public function __construct(
        private readonly BaseConnection $database,
        private readonly SqlStatementReader $statements,
        private readonly string $directory,
        private readonly string $signingKey,
        private readonly int $maxKeep = 6,
    ) {
        if (strlen($this->signingKey) < 32) {
            throw new RuntimeException('The backup signing key is unavailable.');
        }
    }

    /** @return list<array{id: int, name: string, created: string, size: int, sizeMb: string}> */
    public function all(): array
    {
        $this->ensureDirectory();
        $rows = $this->database->table('backup')->select('id, backup_name, created_date')->orderBy('id', 'DESC')->get()->getResultArray();
        $backups = [];
        foreach ($rows as $row) {
            $path = $this->path((string) $row['backup_name']);
            if (
                !is_file($path)
                || is_link($path)
                || !is_file($path . '.sha256')
                || is_link($path . '.sha256')
            ) {
                continue;
            }
            $size = (int) filesize($path);
            $backups[] = [
                'id' => (int) $row['id'],
                'name' => (string) $row['backup_name'],
                'created' => (string) $row['created_date'],
                'size' => $size,
                'sizeMb' => number_format($size / 1_048_576, 2, '.', ''),
            ];
        }

        return $backups;
    }

    public function create(): string
    {
        return $this->createCheckpoint()['name'];
    }

    /** @return array{id: int, name: string} */
    public function createCheckpoint(): array
    {
        $this->ensureDirectory();
        $name = 'fusiongen-' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.sql';
        $path = $this->path($name);
        $handle = fopen($path, 'xb');
        if ($handle === false) {
            throw new RuntimeException('The backup file could not be created.');
        }
        $this->database->table('backup')->insert(['backup_name' => $name]);
        $backupId = (int) $this->database->insertID();
        $completed = false;
        try {
            $this->write($handle, "SET FOREIGN_KEY_CHECKS=0;\n");
            foreach ($this->database->listTables() as $table) {
                $this->dumpTable($handle, $table);
            }
            $this->write($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
            $completed = true;
        } finally {
            fclose($handle);
            if (!$completed) {
                $this->database->table('backup')->where('id', $backupId)->delete();
                @unlink($path);
            }
        }
        try {
            $this->writeSignature($path);
        } catch (RuntimeException $exception) {
            $this->database->table('backup')->where('id', $backupId)->delete();
            @unlink($path);
            @unlink($path . '.sha256');
            throw $exception;
        }
        @chmod($path, 0600);
        @chmod($path . '.sha256', 0600);
        $this->prune();

        return ['id' => $backupId, 'name' => $name];
    }

    public function latestCompletedAt(): ?int
    {
        foreach ($this->all() as $backup) {
            $created = strtotime($backup['created']);
            if ($created !== false) {
                return $created;
            }
        }

        return null;
    }

    public function verifiedPath(int $id): string
    {
        $this->ensureDirectory();
        $row = $this->database->table('backup')->select('backup_name')->where('id', $id)->get()->getRowArray();
        if (!is_array($row)) {
            throw new RuntimeException('The backup does not exist.');
        }
        $path = $this->path((string) $row['backup_name']);
        if (is_link($path) || is_link($path . '.sha256')) {
            throw new RuntimeException('The backup path is unsafe.');
        }
        $signature = is_file($path . '.sha256')
            ? trim((string) file_get_contents($path . '.sha256'))
            : '';
        if (!is_file($path) || !$this->validSignature($path, $signature)) {
            throw new RuntimeException('The backup signature is invalid.');
        }

        return $path;
    }

    public function delete(int $id): void
    {
        $path = $this->verifiedPath($id);
        unlink($path);
        unlink($path . '.sha256');
        $this->database->table('backup')->where('id', $id)->delete();
    }

    public function restore(int $id): void
    {
        $path = $this->verifiedPath($id);
        if ((int) filesize($path) > self::MAX_RESTORE_BYTES) {
            throw new RuntimeException('The backup is too large for in-process restore.');
        }
        foreach ($this->statements->fromFile($path) as $statement) {
            if (preg_match('/^(?:SET FOREIGN_KEY_CHECKS|DROP TABLE IF EXISTS|CREATE TABLE|INSERT INTO)\b/i', ltrim($statement)) !== 1) {
                throw new RuntimeException('The backup contains an unexpected SQL statement.');
            }
            $this->database->query($statement);
        }
    }

    /** @param resource $handle */
    private function dumpTable($handle, string $table): void
    {
        $protected = $this->database->protectIdentifiers($table, true);
        $create = $this->database->query('SHOW CREATE TABLE ' . $protected)->getRowArray();
        if (!is_array($create)) {
            throw new RuntimeException('A database table could not be exported.');
        }
        $ddl = (string) end($create);
        $this->write($handle, "\nDROP TABLE IF EXISTS {$protected};\n{$ddl};\n");
        $offset = 0;
        do {
            $rows = $this->database->table($table)->limit(250, $offset)->get()->getResultArray();
            foreach ($rows as $row) {
                $columns = array_map(fn (string $column): string => $this->database->protectIdentifiers($column, true), array_keys($row));
                $values = array_map(static fn (mixed $value): string => $value === null ? 'NULL' : '0x' . bin2hex((string) $value), array_values($row));
                $this->write($handle, 'INSERT INTO ' . $protected . ' (' . implode(', ', $columns) . ') VALUES (' . implode(', ', $values) . ");\n");
            }
            $offset += count($rows);
        } while (count($rows) === 250);
    }

    private function ensureDirectory(): void
    {
        if (is_link($this->directory)) {
            throw new RuntimeException('The backup directory must not be a symbolic link.');
        }
        if (!is_dir($this->directory) && !mkdir($this->directory, 0700, true) && !is_dir($this->directory)) {
            throw new RuntimeException('The backup directory could not be created.');
        }
        $writeRoot = realpath(WRITEPATH);
        $backupRoot = realpath($this->directory);
        if (
            $writeRoot === false
            || $backupRoot === false
            || !$this->isWithin($backupRoot, $writeRoot)
        ) {
            throw new RuntimeException('The backup directory escaped the writable directory.');
        }
        if (!is_writable($backupRoot)) {
            throw new RuntimeException('The backup directory is not writable.');
        }
    }

    private function prune(): void
    {
        $backups = $this->all();
        foreach (array_slice($backups, max(1, min(100, $this->maxKeep))) as $backup) {
            $this->delete($backup['id']);
        }
    }

    private function path(string $name): string
    {
        if (preg_match('/^fusiongen-[0-9]{8}-[0-9]{6}-[a-f0-9]{8}\.sql$/', $name) !== 1) {
            throw new RuntimeException('The backup filename is invalid.');
        }

        return rtrim($this->directory, '/\\') . DIRECTORY_SEPARATOR . $name;
    }

    private function validSignature(string $path, string $signature): bool
    {
        $prefix = 'hmac-sha256:';
        if (!str_starts_with($signature, $prefix)) {
            return false;
        }
        $expected = substr($signature, strlen($prefix));
        $actual = hash_hmac_file('sha256', $path, $this->signingKey);

        return is_string($actual)
            && preg_match('/^[a-f0-9]{64}$/D', $expected) === 1
            && hash_equals($expected, $actual);
    }

    private function writeSignature(string $path): void
    {
        if (is_link($path) || !is_file($path)) {
            throw new RuntimeException('The backup path is unsafe.');
        }
        $digest = hash_hmac_file('sha256', $path, $this->signingKey);
        if (!is_string($digest)) {
            throw new RuntimeException('The backup signature could not be generated.');
        }

        $signaturePath = $path . '.sha256';
        if (is_link($signaturePath) || (file_exists($signaturePath) && !is_file($signaturePath))) {
            throw new RuntimeException('The backup signature path is unsafe.');
        }
        $temporary = tempnam($this->directory, 'fusiongen-backup-signature-');
        if (
            $temporary === false
            || file_put_contents(
                $temporary,
                'hmac-sha256:' . $digest . PHP_EOL,
                LOCK_EX,
            ) === false
        ) {
            if (is_string($temporary) && is_file($temporary)) {
                @unlink($temporary);
            }

            throw new RuntimeException('The backup signature could not be written.');
        }

        @chmod($temporary, 0600);
        $previous = null;
        if (is_file($signaturePath)) {
            $previous = $signaturePath . '.previous-' . bin2hex(random_bytes(8));
            if (!rename($signaturePath, $previous)) {
                @unlink($temporary);

                throw new RuntimeException('The backup signature could not be replaced.');
            }
        }
        if (!rename($temporary, $signaturePath)) {
            @unlink($temporary);
            if ($previous !== null) {
                @rename($previous, $signaturePath);
            }

            throw new RuntimeException('The backup signature could not be written.');
        }
        if ($previous !== null) {
            @unlink($previous);
        }
        @chmod($signaturePath, 0600);
    }

    /** @param resource $handle */
    private function write($handle, string $contents): void
    {
        if (fwrite($handle, $contents) === false) {
            throw new RuntimeException('The backup could not be written.');
        }
    }

    private function isWithin(string $path, string $root): bool
    {
        $root = rtrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $root), DIRECTORY_SEPARATOR);
        $candidate = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
        if (PHP_OS_FAMILY === 'Windows') {
            $root = strtolower($root);
            $candidate = strtolower($candidate);
        }

        return $candidate === $root || str_starts_with($candidate, $root . DIRECTORY_SEPARATOR);
    }
}
