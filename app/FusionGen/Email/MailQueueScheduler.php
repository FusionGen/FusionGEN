<?php

declare(strict_types=1);

namespace FusionGen\Email;

use RuntimeException;
use Throwable;

/** Runs queued mail after responses and exposes a non-blocking browser fallback. */
final class MailQueueScheduler
{
    private bool $scheduled = false;

    public function __construct(
        private readonly MailQueueRepository $queue,
        private readonly MailQueueProcessor $processor,
        private readonly string $lockPath,
    ) {
    }

    public function schedule(): void
    {
        if (
            $this->scheduled
            || is_cli()
            || !$this->canDetachResponse()
            || !$this->queue->hasPending()
        ) {
            return;
        }

        $this->scheduled = true;
        register_shutdown_function(fn (): bool => $this->runAfterResponse());
    }

    public function processNow(int $limit = 3): bool
    {
        $lock = null;
        try {
            $lock = $this->lock();
            if ($lock === null) {
                return false;
            }
            $this->processor->process($limit);

            return true;
        } catch (Throwable $exception) {
            log_message('warning', 'Mail queue background work failed: {message}', [
                'message' => $exception->getMessage(),
            ]);

            return false;
        } finally {
            if (is_resource($lock)) {
                flock($lock, LOCK_UN);
                fclose($lock);
            }
        }
    }

    private function runAfterResponse(): bool
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        if (!$this->detachResponse()) {
            return false;
        }
        ignore_user_abort(true);

        return $this->processNow(5);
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
            throw new RuntimeException('The mail queue lock directory is unavailable.');
        }
        if (
            is_link($directory)
            || is_link($this->lockPath)
            || (file_exists($this->lockPath) && !is_file($this->lockPath))
        ) {
            throw new RuntimeException('The mail queue lock path is unsafe.');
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
            throw new RuntimeException('The mail queue lock path is unsafe.');
        }

        $handle = fopen($this->lockPath, 'c+b');
        if ($handle === false) {
            throw new RuntimeException('The mail queue lock is unavailable.');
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
            fastcgi_finish_request();

            return true;
        }
        if (function_exists('litespeed_finish_request')) {
            litespeed_finish_request();

            return true;
        }

        return false;
    }
}
