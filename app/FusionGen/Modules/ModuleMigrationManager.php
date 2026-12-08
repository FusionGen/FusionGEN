<?php

declare(strict_types=1);

namespace FusionGen\Modules;

use CodeIgniter\Database\Migration;
use CodeIgniter\Database\MigrationRunner;
use DirectoryIterator;
use ReflectionClass;
use RuntimeException;
use Throwable;

/** Runs convention-based module migrations only against the CMS database. */
final class ModuleMigrationManager
{
    private const CMS_GROUP = 'default';

    public function __construct(
        private readonly MigrationRunner $runner,
        private readonly ModuleAutoloader $autoloader,
    ) {
    }

    public function apply(string $slug, string $modulePath): ModuleMigrationBatch
    {
        $context = $this->context($slug, $modulePath);
        if ($context['migrations'] === []) {
            return new ModuleMigrationBatch($slug, $modulePath, $context['namespace'], []);
        }

        $history = $this->historyByUid($context['namespace']);
        $available = [];
        foreach ($context['migrations'] as $migration) {
            $available[$migration->uid] = true;
        }
        if (array_diff_key($history, $available) !== []) {
            throw new RuntimeException(sprintf(
                'Module "%s" has applied migrations whose files are missing.',
                $slug,
            ));
        }
        $applied = [];
        try {
            foreach ($context['migrations'] as $migration) {
                if (isset($history[$migration->uid])) {
                    continue;
                }
                $this->assertCmsMigration($slug, $migration);
                if (!$this->runner->force(
                    $migration->path,
                    $context['namespace'],
                    self::CMS_GROUP,
                )) {
                    throw new RuntimeException(sprintf(
                        'Migration "%s" for module "%s" failed.',
                        basename($migration->path),
                        $slug,
                    ));
                }
                if (!isset($this->historyByUid($context['namespace'])[$migration->uid])) {
                    throw new RuntimeException(sprintf(
                        'Migration "%s" for module "%s" was not recorded.',
                        basename($migration->path),
                        $slug,
                    ));
                }
                $applied[] = $migration->path;
            }
        } catch (Throwable $exception) {
            try {
                $this->rollbackPaths($context['namespace'], array_reverse($applied));
            } catch (Throwable $rollbackException) {
                log_message('critical', 'Module migration rollback failed for {module}: {type}', [
                    'module' => $slug,
                    'type' => $rollbackException::class,
                ]);

                throw new RuntimeException(
                    'The module migration and its automatic rollback both failed.',
                    0,
                    $rollbackException,
                );
            }

            if ($exception instanceof RuntimeException) {
                throw $exception;
            }

            throw new RuntimeException(
                sprintf('A migration for module "%s" failed.', $slug),
                0,
                $exception,
            );
        }

        return new ModuleMigrationBatch(
            $slug,
            $modulePath,
            $context['namespace'],
            $applied,
        );
    }

    public function rollback(ModuleMigrationBatch $batch): void
    {
        if ($batch->appliedPaths === []) {
            return;
        }

        $this->context($batch->slug, $batch->modulePath);
        $this->rollbackPaths(
            $batch->namespace,
            array_reverse($batch->appliedPaths),
        );
    }

    public function uninstall(string $slug, string $modulePath): int
    {
        try {
            $context = $this->context($slug, $modulePath);
            $available = [];
            foreach ($context['migrations'] as $migration) {
                $this->assertCmsMigration($slug, $migration);
                $available[$migration->uid] = $migration->path;
            }

            $history = array_reverse($this->runner
                ->setNamespace($context['namespace'])
                ->getHistory(self::CMS_GROUP));
            $paths = [];
            foreach ($history as $record) {
                $uid = $this->runner->getObjectUid($record);
                if (!isset($available[$uid])) {
                    throw new RuntimeException(sprintf(
                        'Module "%s" cannot be uninstalled because an applied migration file is missing.',
                        $slug,
                    ));
                }
                $paths[] = $available[$uid];
            }

            $this->rollbackPaths($context['namespace'], $paths);

            return count($paths);
        } catch (Throwable $exception) {
            if ($exception instanceof RuntimeException) {
                throw $exception;
            }

            throw new RuntimeException(
                sprintf('Module "%s" data could not be uninstalled.', $slug),
                0,
                $exception,
            );
        }
    }

    /**
     * @return array{available: int, applied: int, pending: int, missing: int}
     */
    public function status(string $slug, string $modulePath): array
    {
        $context = $this->context($slug, $modulePath);
        $available = [];
        foreach ($context['migrations'] as $migration) {
            $available[$migration->uid] = true;
        }
        $history = $this->historyByUid($context['namespace']);

        return [
            'available' => count($available),
            'applied' => count(array_intersect_key($available, $history)),
            'pending' => count(array_diff_key($available, $history)),
            'missing' => count(array_diff_key($history, $available)),
        ];
    }

    /**
     * @param array<string, string> $modulePaths
     * @return array<string, array{available: int, applied: int, pending: int, missing: int}>
     */
    public function statuses(array $modulePaths): array
    {
        $contexts = [];
        foreach ($modulePaths as $slug => $modulePath) {
            $contexts[$slug] = $this->context($slug, $modulePath);
        }

        $allHistory = [];
        foreach ($this->runner->setNamespace(null)->getHistory(self::CMS_GROUP) as $record) {
            $allHistory[(string) $record->namespace][
                $this->runner->getObjectUid($record)
            ] = $record;
        }

        $statuses = [];
        foreach ($contexts as $slug => $context) {
            $available = [];
            foreach ($context['migrations'] as $migration) {
                $available[$migration->uid] = true;
            }
            $history = $allHistory[$context['namespace']] ?? [];
            $statuses[$slug] = [
                'available' => count($available),
                'applied' => count(array_intersect_key($available, $history)),
                'pending' => count(array_diff_key($available, $history)),
                'missing' => count(array_diff_key($history, $available)),
            ];
        }

        return $statuses;
    }

    /**
     * @return array{namespace: string, migrations: list<object>}
     */
    private function context(string $slug, string $modulePath): array
    {
        $root = realpath($modulePath);
        if (
            $root === false
            || !is_dir($root)
            || is_link($modulePath)
        ) {
            throw new RuntimeException(sprintf(
                'Module "%s" has no safe module root.',
                $slug,
            ));
        }

        $namespace = $this->autoloader->registerDiscoveredNamespace($slug, $root);
        $databaseDirectory = $this->exactDirectory($root, 'Database', $slug);
        if ($databaseDirectory === null) {
            return ['namespace' => $namespace, 'migrations' => []];
        }
        $migrationDirectory = $this->exactDirectory(
            $databaseDirectory,
            'Migrations',
            $slug,
        );
        if ($migrationDirectory === null) {
            return ['namespace' => $namespace, 'migrations' => []];
        }
        if (
            is_link($databaseDirectory)
            || is_link($migrationDirectory)
        ) {
            throw new RuntimeException(sprintf(
                'Module "%s" has an unsafe migration directory.',
                $slug,
            ));
        }
        $migrationRoot = realpath($migrationDirectory);
        if (
            $migrationRoot === false
            || !is_dir($migrationRoot)
            || !str_starts_with($migrationRoot . DIRECTORY_SEPARATOR, $root . DIRECTORY_SEPARATOR)
        ) {
            throw new RuntimeException(sprintf(
                'Module "%s" has an unsafe migration directory.',
                $slug,
            ));
        }
        foreach (new DirectoryIterator($migrationRoot) as $entry) {
            if ($entry->isDot()) {
                continue;
            }
            if (
                !$entry->isFile()
                || $entry->isLink()
                || preg_match(
                    '/^\d{4}[-_]\d{2}[-_]\d{2}[-_]\d{6}_[A-Za-z][A-Za-z0-9_]*\.php$/',
                    $entry->getFilename(),
                ) !== 1
            ) {
                throw new RuntimeException(sprintf(
                    'Module "%s" has an invalid migration directory entry.',
                    $slug,
                ));
            }
        }

        $migrations = array_values($this->runner
            ->setNamespace($namespace)
            ->findMigrations());
        foreach ($migrations as $migration) {
            $path = realpath($migration->path);
            if (
                $path === false
                || !is_file($path)
                || is_link($migration->path)
                || !str_starts_with($path, $migrationRoot . DIRECTORY_SEPARATOR)
            ) {
                throw new RuntimeException(sprintf(
                    'Module "%s" exposed a migration outside its migration directory.',
                    $slug,
                ));
            }
            $migration->path = $path;
        }

        return ['namespace' => $namespace, 'migrations' => $migrations];
    }

    private function exactDirectory(
        string $parent,
        string $expected,
        string $slug,
    ): ?string {
        $path = null;
        foreach (new DirectoryIterator($parent) as $entry) {
            if ($entry->isDot() || strcasecmp($entry->getFilename(), $expected) !== 0) {
                continue;
            }
            if ($entry->getFilename() !== $expected || !$entry->isDir() || $entry->isLink()) {
                throw new RuntimeException(sprintf(
                    'Module "%s" has invalid database directory casing or type.',
                    $slug,
                ));
            }
            if ($path !== null) {
                throw new RuntimeException(sprintf(
                    'Module "%s" has duplicate database directories.',
                    $slug,
                ));
            }
            $path = $entry->getPathname();
        }

        return $path;
    }

    /** @return array<string, object> */
    private function historyByUid(string $namespace): array
    {
        $history = [];
        foreach ($this->runner->setNamespace($namespace)->getHistory(self::CMS_GROUP) as $record) {
            $history[$this->runner->getObjectUid($record)] = $record;
        }

        return $history;
    }

    /** @param list<string> $paths */
    private function rollbackPaths(string $namespace, array $paths): void
    {
        foreach ($paths as $path) {
            $before = $this->historyByUid($namespace);
            $migration = null;
            foreach ($this->runner->setNamespace($namespace)->findMigrations() as $candidate) {
                if (realpath($candidate->path) === realpath($path)) {
                    $migration = $candidate;
                    break;
                }
            }
            if ($migration === null || !isset($before[$migration->uid])) {
                continue;
            }
            if (!$this->runner->force($path, $namespace, self::CMS_GROUP)) {
                throw new RuntimeException(sprintf(
                    'Module migration "%s" could not be rolled back.',
                    basename($path),
                ));
            }
            if (isset($this->historyByUid($namespace)[$migration->uid])) {
                throw new RuntimeException(sprintf(
                    'Module migration "%s" remains recorded after rollback.',
                    basename($path),
                ));
            }
        }
    }

    private function assertCmsMigration(string $slug, object $migration): void
    {
        require_once $migration->path;
        if (
            !class_exists($migration->class, false)
            || !is_subclass_of($migration->class, Migration::class)
        ) {
            throw new RuntimeException(sprintf(
                'Module "%s" has an invalid migration class.',
                $slug,
            ));
        }

        $reflection = new ReflectionClass($migration->class);
        $properties = $reflection->getDefaultProperties();
        $constructor = $reflection->getConstructor();
        if (
            ($properties['DBGroup'] ?? null) !== null
            || ($constructor !== null && $constructor->getDeclaringClass()->getName() !== Migration::class)
        ) {
            throw new RuntimeException(sprintf(
                'Module "%s" migrations may use only the standard CMS migration constructor and database.',
                $slug,
            ));
        }
    }
}
