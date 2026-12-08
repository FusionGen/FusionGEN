<?php

declare(strict_types=1);

namespace Modules\Admin\Services;

use CodeIgniter\Cache\CacheInterface;
use RuntimeException;
use Throwable;

/** Starts due CMS backups only after the visitor response has been detached. */
final class AutomaticBackupScheduler
{
    private const CHECK_CACHE_KEY = 'admin_automatic_backup_next_check';

    private bool $scheduled = false;

    public function __construct(
        private readonly CmsBackupManager $backups,
        private readonly CacheInterface $cache,
        private readonly string $lockPath,
        private readonly bool $enabled,
        private readonly int $intervalSeconds,
    ) {
    }

    public function schedule(): void
    {
        if (
            $this->scheduled
            || !$this->enabled
            || !$this->canDetachResponse()
            || !$this->isDue()
        ) {
            return;
        }

        $this->scheduled = true;
        register_shutdown_function(function (): void {
            $this->runAfterResponse();
        });
    }

    private function runAfterResponse(): void
    {
        try {
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_write_close();
            }
            if (!$this->detachResponse()) {
                return;
            }
        } catch (Throwable $exception) {
            log_message('warning', 'The response could not be detached for an automatic CMS backup: {message}', [
                'message' => $exception->getMessage(),
            ]);

            return;
        }

        ignore_user_abort(true);
        $lock = null;
        try {
            $lock = $this->lock();
            if ($lock === null || !$this->isDue(true)) {
                return;
            }

            $name = $this->backups->create();
            $this->cache->save(
                self::CHECK_CACHE_KEY,
                time() + $this->intervalSeconds,
                min(60, $this->intervalSeconds),
            );
            $this->audit('automatic_backup', 'Automatic CMS backup completed.', [
                'backup' => $name,
            ]);
        } catch (Throwable $exception) {
            $this->cache->delete(self::CHECK_CACHE_KEY);
            log_message('error', 'Automatic CMS backup failed: {message}', [
                'message' => $exception->getMessage(),
            ]);
            $this->audit('automatic_backup_failed', 'Automatic CMS backup failed.');
        } finally {
            if (is_resource($lock)) {
                flock($lock, LOCK_UN);
                fclose($lock);
            }
        }
    }

    private function isDue(bool $fresh = false): bool
    {
        if (!$fresh) {
            $nextCheck = $this->cache->get(self::CHECK_CACHE_KEY);
            if (is_int($nextCheck) && $nextCheck > time()) {
                return false;
            }
        }

        $lastBackup = $this->backups->latestCompletedAt();
        if ($lastBackup === null) {
            return true;
        }

        $nextBackup = $lastBackup + $this->intervalSeconds;
        if ($nextBackup <= time()) {
            return true;
        }

        $this->cache->save(
            self::CHECK_CACHE_KEY,
            $nextBackup,
            min(60, max(1, $nextBackup - time())),
        );

        return false;
    }

    /** @return resource|null */
    private function lock()
    {
        $directory = dirname($this->lockPath);
        if (
            !is_dir($directory)
            && !mkdir($directory, 0700, true)
            && !is_dir($directory)
        ) {
            throw new RuntimeException('The automatic backup lock directory could not be created.');
        }
        if (
            is_link($directory)
            || is_link($this->lockPath)
            || (file_exists($this->lockPath) && !is_file($this->lockPath))
        ) {
            throw new RuntimeException('The automatic backup lock path is unsafe.');
        }

        $writeRoot = realpath(WRITEPATH);
        $lockDirectory = realpath($directory);
        if (
            $writeRoot === false
            || $lockDirectory === false
            || !str_starts_with(
                $lockDirectory . DIRECTORY_SEPARATOR,
                $writeRoot . DIRECTORY_SEPARATOR,
            )
        ) {
            throw new RuntimeException('The automatic backup lock path is unsafe.');
        }

        $handle = fopen($this->lockPath, 'c+b');
        if ($handle === false) {
            throw new RuntimeException('The automatic backup lock could not be opened.');
        }
        @chmod($this->lockPath, 0600);
        if (!flock($handle, LOCK_EX | LOCK_NB)) {
            fclose($handle);

            return null;
        }

        return $handle;
    }

    private function canDetachResponse(): bool
    {
        return function_exists('fastcgi_finish_request')
            || function_exists('litespeed_finish_request');
    }

    private function detachResponse(): bool
    {
        if (function_exists('fastcgi_finish_request')) {
            return fastcgi_finish_request();
        }
        if (function_exists('litespeed_finish_request')) {
            litespeed_finish_request();

            return true;
        }

        return false;
    }

    /** @param array<string, mixed> $context */
    private function audit(string $event, string $message, array $context = []): void
    {
        try {
            service('cmsAuditLogger')->record(
                'admin',
                'backup',
                $event,
                $message,
                $context,
            );
        } catch (Throwable $exception) {
            log_message('critical', 'Automatic backup audit write failed: {message}', [
                'message' => $exception->getMessage(),
            ]);
        }
    }
}
