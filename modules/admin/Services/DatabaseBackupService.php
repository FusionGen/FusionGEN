<?php

declare(strict_types=1);

namespace Modules\Admin\Services;

use Closure;
use RuntimeException;
use Throwable;

final class DatabaseBackupService
{
    public function __construct(
        private readonly DatabaseBackupCatalog $catalog,
        private readonly DatabaseBackupStore $store,
        private readonly DatabaseBackupPolicies $policies,
        private readonly Closure $dump,
        private readonly string $signingKey,
    ) {
        if (strlen($signingKey) < 32) throw new RuntimeException('backup_key_missing');
    }

    public function targets(): array { return $this->catalog->all(); }
    public function save(array $input): void { $this->policies->save($input, $this->targets()); }

    public function view(): array
    {
        $policies = $this->policies->all($this->targets());
        $rows = [];
        foreach ($this->targets() as $target) {
            $records = $this->records($target['id']);
            $last = $records[0]['created'] ?? 0;
            $rows[] = $target + $policies[$target['id']] + ['usage' => implode(', ', $target['uses']),
                'count' => count($records), 'last' => $last ? gmdate('Y-m-d H:i:s', $last) . ' UTC' : '—',
                'next' => $last ? gmdate('Y-m-d H:i:s', $last + $policies[$target['id']]['interval_minutes'] * 60) . ' UTC' : '—',
                'queued' => is_file($this->store->path($target['id'] . '.request.json')),
                'state' => $this->store->read($target['id'] . '.state.json'), 'backups' => $records];
        }
        return $rows;
    }

    public function queue(string $id): void
    {
        if (!in_array($id, array_column($this->targets(), 'id'), true)) throw new RuntimeException('backup_target_missing');
        $lock = $this->store->lock($id . '.queue.lock', true);
        try { $this->store->write($id . '.request.json', ['requested' => time(), 'nonce' => bin2hex(random_bytes(12))]); }
        finally { flock($lock, LOCK_UN); fclose($lock); }
    }

    /** Shared runner for background and optional CLI execution. */
    public function run(bool $dryRun = false, int $maxTargets = PHP_INT_MAX): array
    {
        $lock = $this->store->lock('runner.lock');
        if ($lock === null) return ['busy' => true, 'completed' => [], 'failed' => [], 'due' => []];
        $result = ['busy' => false, 'completed' => [], 'failed' => [], 'due' => []];
        try {
            $policies = $this->policies->all($this->targets());
            $targets = $this->targets();
            if ($maxTargets === 1) {
                // Fair turns: a failing first database must not starve the remaining databases.
                $attempts = [];
                foreach ($targets as $target) {
                    $state = $this->store->read($target['id'] . '.state.json');
                    $attempts[$target['id']] = $state['attempt_us'] ?? (($state['time'] ?? 0) * 1000000);
                }
                usort($targets, static fn (array $a, array $b): int => $attempts[$a['id']] <=> $attempts[$b['id']]);
            }
            foreach ($targets as $target) {
                if (!$dryRun && count($result['completed']) + count($result['failed']) >= max(1, $maxTargets)) break;
                $id = $target['id']; $policy = $policies[$id];
                $last = $this->records($id)[0]['created'] ?? 0;
                $request = $this->store->path($id . '.request.json');
                $requested = $this->store->read($id . '.request.json');
                if (!is_file($request) && (!$policy['enabled'] || $last + $policy['interval_minutes'] * 60 > time())) continue;
                $result['due'][] = $id;
                if ($dryRun) continue;
                $name = $id . '-' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(6)) . '.sql';
                $attempt = (int) (microtime(true) * 1000000);
                try {
                    ($this->dump)($this->catalog->configuration($id), $policy, $this->store, $name . '.part');
                    $part = $this->store->path($name . '.part'); $path = $this->store->path($name);
                    clearstatcache(true, $part);
                    if (!is_file($part) || filesize($part) === 0 || !rename($part, $path)) throw new RuntimeException('backup_write_failed');
                    clearstatcache(true, $path);
                    $record = ['target' => $id, 'name' => $name, 'created' => time(), 'created_us' => (int) (microtime(true) * 1000000), 'bytes' => filesize($path),
                        'digest' => hash_hmac_file('sha256', $path, $this->signingKey)];
                    if (!is_string($record['digest'])) throw new RuntimeException('backup_write_failed');
                    $record['signature'] = $this->signature($record);
                    $this->store->write($name . '.backup.json', $record);
                    $this->store->write($id . '.state.json', ['ok' => true, 'time' => time(), 'attempt_us' => $attempt]);
                    $queueLock = $this->store->lock($id . '.queue.lock', true);
                    try {
                        if (is_file($request) && $this->store->read($id . '.request.json') === $requested) unlink($request);
                    } finally { flock($queueLock, LOCK_UN); fclose($queueLock); }
                    // Only after complete, signed output is durable may this target's old dumps rotate.
                    try {
                        foreach (array_slice($this->records($id), $policy['max_keep']) as $old) {
                            unlink($this->store->path($old['name']));
                            unlink($this->store->path($old['name'] . '.backup.json'));
                        }
                    } catch (Throwable) {
                        log_message('warning', 'Database backup retention cleanup deferred for target {target}.', ['target' => $id]);
                    }
                    $result['completed'][] = $id;
                } catch (Throwable $error) {
                    $safeCode = in_array($error->getMessage(), ['backup_client_failed', 'backup_client_timeout',
                        'backup_client_invalid', 'backup_connection_unsupported', 'backup_write_failed'], true)
                        ? $error->getMessage() : 'backup_failed';
                    $this->store->write($id . '.state.json', ['ok' => false, 'time' => time(), 'attempt_us' => $attempt, 'code' => $safeCode]);
                    $result['failed'][] = $id;
                    // IDs only: exception messages, native stderr and credentials are intentionally excluded.
                    log_message('error', 'Database backup failed for target {target}: {code}.', ['target' => $id, 'code' => $safeCode]);
                    log_message('debug', 'Database backup exception {errorType} in {errorFile}:{errorLine}.',
                        ['errorType' => get_class($error), 'errorFile' => basename($error->getFile()), 'errorLine' => $error->getLine()]);
                } finally {
                    $part = $this->store->path($name . '.part');
                    if (is_file($part)) unlink($part);
                }
            }
        } finally { flock($lock, LOCK_UN); fclose($lock); }
        return $result;
    }

    private function signature(array $record): string
    {
        unset($record['signature']);
        return hash_hmac('sha256', json_encode($record, JSON_THROW_ON_ERROR), $this->signingKey);
    }

    public function records(string $id): array
    {
        if (preg_match('/^[a-f0-9]{64}$/D', $id) !== 1) throw new RuntimeException('backup_target_missing');
        $rows = [];
        foreach ($this->store->names($id) as $metadata) {
            if (!str_starts_with($metadata, $id . '-')) continue;
            try {
                $row = $this->store->read($metadata);
                if (($row['target'] ?? '') !== $id || !is_string($row['signature'] ?? null)
                    || !hash_equals($this->signature($row), $row['signature'])
                    || preg_match('/^' . $id . '-[0-9]{8}-[0-9]{6}-[a-f0-9]{12}\.sql$/D', $row['name'] ?? '') !== 1
                    || $metadata !== $row['name'] . '.backup.json') continue;
                $path = $this->store->path($row['name']);
                if (is_file($path) && filesize($path) === $row['bytes']) {
                    $rows[] = $row + ['date' => gmdate('Y-m-d H:i:s', $row['created']) . ' UTC', 'sizeMb' => number_format($row['bytes'] / 1048576, 2)];
                }
            } catch (Throwable) { /* Invalid metadata is neither trusted nor automatically deleted. */ }
        }
        usort($rows, static fn (array $a, array $b): int => ($b['created_us'] <=> $a['created_us']) ?: strcmp($b['name'], $a['name']));
        return $rows;
    }

    public function download(string $id, string $name): string
    {
        foreach ($this->records($id) as $record) {
            if ($record['name'] !== $name) continue;
            $path = $this->store->path($name);
            $digest = hash_hmac_file('sha256', $path, $this->signingKey);
            if (is_string($digest) && hash_equals($record['digest'], $digest)) return $path;
        }
        throw new RuntimeException('backup_signature_invalid');
    }
}
