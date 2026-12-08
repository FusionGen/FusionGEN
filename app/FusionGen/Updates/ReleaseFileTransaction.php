<?php

declare(strict_types=1);

namespace FusionGen\Updates;

use RuntimeException;
use Throwable;

/** Applies manifest-listed files with an on-disk rollback journal. */
final class ReleaseFileTransaction
{
    /** @var list<array{path: string, action: string, original: bool, state: string}> */
    private array $operations = [];
    private string $transaction = '';
    private string $backupRoot = '';
    private string $journalPath = '';

    public function __construct(
        private readonly string $transactionRoot,
        private readonly UpdatePathPolicy $paths,
    ) {
    }

    public function apply(string $stage, ReleaseManifest $manifest, callable $afterFiles): void
    {
        $this->begin($manifest->version);
        try {
            $files = $manifest->files;
            usort($files, static function (array $left, array $right): int {
                if ($left['path'] === 'fusiongen.json') {
                    return 1;
                }
                if ($right['path'] === 'fusiongen.json') {
                    return -1;
                }

                return strcmp($left['path'], $right['path']);
            });
            foreach ($files as $file) {
                if ($file['preserve'] && is_file(
                    $this->paths->destination($file['path'], true),
                )) {
                    continue;
                }
                $source = rtrim($stage, '/\\')
                    . DIRECTORY_SEPARATOR
                    . str_replace('/', DIRECTORY_SEPARATOR, $file['path']);
                $this->replace($file['path'], $source, $file);
            }
            foreach ($manifest->delete as $path) {
                $this->delete($path);
            }
            $this->writeJournal('migrating');
            $afterFiles();
            $this->writeJournal('complete');
        } catch (Throwable $exception) {
            try {
                $this->rollback();
            } catch (Throwable $rollbackException) {
                throw new RuntimeException(
                    'The FusionGEN update and automatic file rollback both failed.',
                    0,
                    $rollbackException,
                );
            }
            throw $exception;
        }
    }

    public function finish(): void
    {
        if ($this->transaction !== '') {
            $this->remove($this->transaction);
        }
        $this->reset();
    }

    private function begin(string $version): void
    {
        if (
            (!is_dir($this->transactionRoot)
                && !mkdir($this->transactionRoot, 0700, true)
                && !is_dir($this->transactionRoot))
            || is_link($this->transactionRoot)
        ) {
            throw new RuntimeException('The update transaction directory is unavailable.');
        }
        $this->transaction = rtrim($this->transactionRoot, '/\\')
            . DIRECTORY_SEPARATOR
            . $version
            . '-'
            . bin2hex(random_bytes(8));
        $this->backupRoot = $this->transaction . DIRECTORY_SEPARATOR . 'files';
        $this->journalPath = $this->transaction . DIRECTORY_SEPARATOR . 'journal.json';
        if (!mkdir($this->backupRoot, 0700, true)) {
            $this->reset();
            throw new RuntimeException('The update rollback directory could not be created.');
        }
        $this->writeJournal('applying');
    }

    /** @param array{path: string, size: int, digest: string, preserve: bool} $metadata */
    private function replace(string $path, string $source, array $metadata): void
    {
        if (!is_file($source) || is_link($source)) {
            throw new RuntimeException('A staged release file is unavailable.');
        }
        $actualSize = filesize($source);
        $actualDigest = hash_file('sha256', $source);
        if (
            $actualSize !== $metadata['size']
            || !is_string($actualDigest)
            || !hash_equals(substr($metadata['digest'], 7), $actualDigest)
        ) {
            throw new RuntimeException('A staged release file changed before installation.');
        }

        $destination = $this->paths->destination($path, $metadata['preserve']);
        $this->ensureDestinationDirectory(dirname($destination));
        if (is_link($destination) || (file_exists($destination) && !is_file($destination))) {
            throw new RuntimeException('A release destination is unsafe.');
        }
        $operation = $this->plan($path, 'replace', is_file($destination));
        if ($this->operations[$operation]['original']) {
            $this->preserve($path, $destination);
            $this->operations[$operation]['state'] = 'preserved';
            $this->writeJournal('applying');
        }

        $temporary = tempnam(dirname($destination), '.fusiongen-update-');
        if ($temporary === false) {
            throw new RuntimeException('A release destination temporary file could not be created.');
        }
        try {
            if (
                !copy($source, $temporary)
                || filesize($temporary) !== $metadata['size']
                || !hash_equals(
                    substr($metadata['digest'], 7),
                    (string) hash_file('sha256', $temporary),
                )
            ) {
                throw new RuntimeException('A release file could not be copied safely.');
            }
            @chmod($temporary, $path === 'spark' ? 0755 : 0644);
            if (!@rename($temporary, $destination)) {
                throw new RuntimeException('A release file could not be installed atomically.');
            }
        } finally {
            if (is_file($temporary)) {
                @unlink($temporary);
            }
        }
        $this->operations[$operation]['state'] = 'installed';
        $this->writeJournal('applying');
    }

    private function delete(string $path): void
    {
        $destination = $this->paths->destination($path);
        if (!file_exists($destination)) {
            return;
        }
        if (!is_file($destination) || is_link($destination)) {
            throw new RuntimeException('A release deletion destination is unsafe.');
        }
        $operation = $this->plan($path, 'delete', true);
        $this->preserve($path, $destination);
        $this->operations[$operation]['state'] = 'preserved';
        $this->writeJournal('applying');
    }

    private function plan(string $path, string $action, bool $original): int
    {
        $this->operations[] = [
            'path' => $path,
            'action' => $action,
            'original' => $original,
            'state' => 'planned',
        ];
        $this->writeJournal('applying');

        return array_key_last($this->operations);
    }

    private function preserve(string $path, string $source): void
    {
        $backup = $this->backupPath($path);
        $directory = dirname($backup);
        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new RuntimeException('A rollback directory could not be created.');
        }
        if (!@rename($source, $backup)) {
            throw new RuntimeException('An existing release file could not be preserved.');
        }
    }

    private function rollback(): void
    {
        $this->writeJournal('rolling_back');
        foreach (array_reverse($this->operations) as $operation) {
            $destination = $this->paths->destination($operation['path']);
            $backup = $this->backupPath($operation['path']);
            if (
                $operation['action'] === 'replace'
                && $operation['state'] === 'installed'
                && is_file($destination)
            ) {
                if (is_link($destination) || !@unlink($destination)) {
                    throw new RuntimeException('An installed release file could not be removed during rollback.');
                }
            }
            if ($operation['original'] && is_file($backup)) {
                $this->ensureDestinationDirectory(dirname($destination));
                if (!@rename($backup, $destination)) {
                    throw new RuntimeException('An original release file could not be restored.');
                }
            }
        }
        $this->writeJournal('rolled_back');
    }

    private function ensureDestinationDirectory(string $directory): void
    {
        $root = $this->paths->root();
        if (!str_starts_with($directory . DIRECTORY_SEPARATOR, $root . DIRECTORY_SEPARATOR)) {
            throw new RuntimeException('A release destination directory is outside the application.');
        }
        $relative = ltrim(substr($directory, strlen($root)), '/\\');
        $current = $root;
        foreach (preg_split('#[\\\\/]#', $relative) ?: [] as $segment) {
            if ($segment === '') {
                continue;
            }
            $current .= DIRECTORY_SEPARATOR . $segment;
            if (is_link($current)) {
                throw new RuntimeException('A release destination contains a symbolic link.');
            }
            if (!is_dir($current) && !mkdir($current, 0755)) {
                throw new RuntimeException('A release destination directory could not be created.');
            }
        }
    }

    private function backupPath(string $path): string
    {
        return $this->backupRoot
            . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, $path);
    }

    private function writeJournal(string $state): void
    {
        $json = json_encode([
            'schema' => 1,
            'state' => $state,
            'updatedAt' => time(),
            'operations' => $this->operations,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . PHP_EOL;
        $temporary = tempnam($this->transaction, 'journal-');
        if ($temporary === false) {
            throw new RuntimeException('The update rollback journal could not be created.');
        }
        try {
            if (
                file_put_contents($temporary, $json, LOCK_EX) === false
            ) {
                throw new RuntimeException('The update rollback journal could not be written.');
            }
            if (!@rename($temporary, $this->journalPath)) {
                $this->replaceJournalOnWindows($temporary);
            }
            @chmod($this->journalPath, 0600);
        } finally {
            if (is_file($temporary)) {
                @unlink($temporary);
            }
        }
    }

    private function replaceJournalOnWindows(string $temporary): void
    {
        if (!is_file($this->journalPath) || is_link($this->journalPath)) {
            throw new RuntimeException('The update rollback journal could not be replaced.');
        }
        $previous = $this->journalPath . '.previous';
        if (is_link($previous) || (is_file($previous) && !@unlink($previous))) {
            throw new RuntimeException('The previous update rollback journal is unsafe.');
        }
        if (!@rename($this->journalPath, $previous)) {
            throw new RuntimeException('The current update rollback journal could not be preserved.');
        }
        if (!@rename($temporary, $this->journalPath)) {
            @rename($previous, $this->journalPath);
            throw new RuntimeException('The update rollback journal could not be installed.');
        }
        @unlink($previous);
    }

    private function remove(string $directory): void
    {
        if (!is_dir($directory) || is_link($directory)) {
            return;
        }
        foreach (scandir($directory) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $path = $directory . DIRECTORY_SEPARATOR . $entry;
            if (is_dir($path) && !is_link($path)) {
                $this->remove($path);
            } else {
                @unlink($path);
            }
        }
        @rmdir($directory);
    }

    private function reset(): void
    {
        $this->operations = [];
        $this->transaction = '';
        $this->backupRoot = '';
        $this->journalPath = '';
    }
}
