<?php

declare(strict_types=1);

namespace Modules\Admin\Services;

use RuntimeException;

/** Private, path-confined storage. All filenames are application-generated, never request paths. */
final class DatabaseBackupStore
{
    public function __construct(private readonly string $root, string $writeRoot)
    {
        $base = realpath($writeRoot);
        if ($base === false || is_link($writeRoot) || is_link($root) || realpath(dirname($root)) !== $base) throw new RuntimeException('backup_storage_unsafe');
        $old = umask(0077);
        try {
            if (!is_dir($root) && !mkdir($root, 0700, true) && !is_dir($root)) throw new RuntimeException('backup_storage_unavailable');
        } finally { umask($old); }
        $resolved = realpath($root);
        if ($resolved === false || !str_starts_with($resolved . DIRECTORY_SEPARATOR, $base . DIRECTORY_SEPARATOR)) {
            throw new RuntimeException('backup_storage_unsafe');
        }
        if (!is_file($this->path('.htaccess'))) {
            file_put_contents($this->path('.htaccess'), "Require all denied\n", LOCK_EX);
        }
    }

    public function path(string $name): string
    {
        if ($name !== '.htaccess' && preg_match('/^[a-zA-Z0-9][a-zA-Z0-9_.-]{0,180}$/D', $name) !== 1) {
            throw new RuntimeException('backup_path_invalid');
        }
        $path = $this->root . DIRECTORY_SEPARATOR . $name;
        if (is_link($path) || (file_exists($path) && !is_file($path))) throw new RuntimeException('backup_path_unsafe');
        return $path;
    }

    public function read(string $name): array
    {
        $path = $this->path($name);
        if (!is_file($path)) return [];
        if (filesize($path) > 2_097_152) throw new RuntimeException('backup_metadata_invalid');
        $data = json_decode((string) file_get_contents($path), true, 16, JSON_THROW_ON_ERROR);
        if (!is_array($data)) throw new RuntimeException('backup_metadata_invalid');
        return $data;
    }

    public function write(string $name, array $data): void
    {
        $path = $this->path($name);
        $temporary = $this->path('tmp-' . bin2hex(random_bytes(12)));
        $handle = $this->create(basename($temporary));
        try {
            $json = json_encode($data, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT);
            if (fwrite($handle, $json) !== strlen($json) || !fflush($handle)) throw new RuntimeException('backup_write_failed');
            if (function_exists('fsync') && !fsync($handle)) throw new RuntimeException('backup_write_failed');
            fclose($handle); $handle = null;
            if (!rename($temporary, $path)) throw new RuntimeException('backup_write_failed');
        } finally {
            if (is_resource($handle)) fclose($handle);
            if (is_file($temporary)) unlink($temporary);
        }
    }

    public function create(string $name)
    {
        $old = umask(0077);
        try { $handle = fopen($this->path($name), 'x+b'); } finally { umask($old); }
        if ($handle === false) throw new RuntimeException('backup_write_failed');
        @chmod($this->path($name), 0600);
        return $handle;
    }

    public function lock(string $name, bool $wait = false)
    {
        $path = $this->path($name);
        $old = umask(0077);
        try { $handle = fopen($path, 'c+b'); } finally { umask($old); }
        if ($handle === false) throw new RuntimeException('backup_lock_failed');
        if (!flock($handle, LOCK_EX | ($wait ? 0 : LOCK_NB))) { fclose($handle); return null; }
        return $handle;
    }

    public function names(string $target): array
    {
        if (preg_match('/^[a-f0-9]{64}$/D', $target) !== 1) throw new RuntimeException('backup_target_missing');
        return array_values(array_map('basename', glob($this->root . DIRECTORY_SEPARATOR . $target . '-*.backup.json') ?: []));
    }
}
