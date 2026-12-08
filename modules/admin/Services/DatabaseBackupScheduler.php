<?php

declare(strict_types=1);

namespace Modules\Admin\Services;

use Closure;
use RuntimeException;
use Throwable;

/** Visitor-triggered scheduling. Public dispatch tickets authorize only already-due maintenance. */
final class DatabaseBackupScheduler
{
    public function __construct(
        private readonly DatabaseBackupStore $store,
        private readonly Closure $backups,
        private readonly string $key,
        private readonly ?Closure $clock = null,
    ) {
        if (strlen($key) < 32) throw new RuntimeException('backup_key_missing');
    }

    private function now(): int { return $this->clock === null ? time() : ($this->clock)(); }

    private function signature(string $value): string
    {
        $key = hash_hmac('sha256', 'database-backup-background-v1', $this->key, true);
        return hash_hmac('sha256', $value, $key);
    }

    /** Read/check at most once per minute; an unclaimed ticket may be delivered to another visitor. */
    public function ticket(): ?string
    {
        $lock = $this->store->lock('background.lock');
        if ($lock === null) return null;
        try {
            $now = $this->now();
            $state = $this->store->read('background.json');
            if (($state['expires'] ?? 0) > $now && preg_match('/^[a-f0-9]{64}$/D', $state['nonce'] ?? '') === 1) {
                $value = $state['expires'] . '.' . $state['nonce'];
                return $value . '.' . $this->signature($value);
            }
            if (($state['next_check'] ?? 0) > $now) return null;
            $due = ($this->backups)()->run(true);
            $state = ['next_check' => $now + 60, 'expires' => 0, 'nonce' => ''];
            if (!$due['busy'] && $due['due'] !== []) {
                $state['nonce'] = bin2hex(random_bytes(32));
                $state['expires'] = $now + 120;
            }
            $this->store->write('background.json', $state);
            if ($state['nonce'] === '') return null;
            $value = $state['expires'] . '.' . $state['nonce'];
            return $value . '.' . $this->signature($value);
        } finally { flock($lock, LOCK_UN); fclose($lock); }
    }

    /** Atomic, expiring, single-use authorization; no job options are accepted from the browser. */
    public function claim(string $ticket): bool
    {
        if (preg_match('/^([0-9]{10})\.([a-f0-9]{64})\.([a-f0-9]{64})$/D', $ticket, $matches) !== 1) return false;
        $now = $this->now(); $expires = (int) $matches[1];
        if ($expires <= $now || $expires > $now + 120
            || !hash_equals($this->signature($matches[1] . '.' . $matches[2]), $matches[3])) return false;
        $lock = $this->store->lock('background.lock');
        if ($lock === null) return false;
        try {
            $state = $this->store->read('background.json');
            if (($state['expires'] ?? 0) !== $expires || !hash_equals((string) ($state['nonce'] ?? ''), $matches[2])) return false;
            $this->store->write('background.json', ['next_check' => $now + 60, 'expires' => 0, 'nonce' => '']);
            return true;
        } finally { flock($lock, LOCK_UN); fclose($lock); }
    }

    public function process(): void
    {
        try {
            if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
            ignore_user_abort(true);
            if (function_exists('set_time_limit')) @set_time_limit(0);
            if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
            elseif (function_exists('litespeed_finish_request')) litespeed_finish_request();
            // Existing global runner lock prevents concurrency with browser, FPM and optional CLI jobs.
            ($this->backups)()->run(false, 1);
        } catch (Throwable) {
            log_message('error', 'Automatic database backup worker failed. Check private storage and database configuration.');
        }
    }
}
