<?php

declare(strict_types=1);

namespace Modules\Admin\Services;

use RuntimeException;

/** Streams the native client directly to disk. No shell, password arguments, or buffered SQL. */
final class DatabaseBackupDumper
{
    public function __construct(private readonly string $binary, private readonly int $timeout) {}

    public static function detectBinary(string $phpBinary): string
    {
        // XAMPP: CLI reports php/php.exe, but Apache reports apache/bin/httpd.exe as PHP_BINARY.
        foreach ([dirname($phpBinary, 2) . '/mysql/bin/mysqldump.exe', dirname($phpBinary, 3) . '/mysql/bin/mysqldump.exe',
            '/usr/bin/mariadb-dump', '/usr/bin/mysqldump'] as $candidate) {
            if (is_file($candidate)) return $candidate;
        }
        return 'mysqldump';
    }

    public static function optionFile(array $config): string
    {
        $values = ['host' => $config['hostname'], 'port' => (int) ($config['port'] ?? 3306),
            'user' => $config['username'] ?? '', 'password' => $config['password'] ?? '', 'default-character-set' => 'utf8mb4'];
        if (str_starts_with((string) $config['hostname'], '/')) {
            $values['socket'] = $config['hostname']; $values['host'] = 'localhost'; $values['protocol'] = 'SOCKET';
        }
        if (!empty($config['encrypt'])) {
            // Each client recognizes its own required TLS mode and skips the other's name.
            $values['loose-ssl'] = '1';
            $values['loose-ssl-mode'] = 'REQUIRED';
            if (is_array($config['encrypt'])) {
                foreach (['ssl_key', 'ssl_cert', 'ssl_ca', 'ssl_capath', 'ssl_cipher'] as $key) {
                    if (!empty($config['encrypt'][$key])) $values[str_replace('_', '-', $key)] = $config['encrypt'][$key];
                }
                if (array_key_exists('ssl_verify', $config['encrypt'])) {
                    $values['loose-ssl-verify-server-cert'] = $config['encrypt']['ssl_verify'] ? '1' : '0';
                    $values['loose-ssl-mode'] = $config['encrypt']['ssl_verify'] ? 'VERIFY_IDENTITY' : 'REQUIRED';
                }
            }
        }
        if (array_key_exists('encrypt', $config) && $config['encrypt'] === false) {
            // Honor explicit non-TLS settings, including newer MariaDB client defaults.
            $values['loose-skip-ssl'] = '1';
            $values['loose-ssl-mode'] = 'DISABLED';
        }
        $text = "[client]\n";
        foreach ($values as $key => $value) {
            if (str_contains((string) $value, "\0")) throw new RuntimeException('backup_connection_unsupported');
            $escaped = strtr((string) $value, ["\\" => "\\\\", '"' => '\\"', "\n" => '\\n', "\r" => '\\r', "\t" => '\\t', "\0" => '']);
            $text .= $key . '="' . $escaped . "\"\n";
        }
        return $text;
    }

    public function dump(array $config, array $policy, DatabaseBackupStore $store, string $name): void
    {
        if (!function_exists('proc_open') || preg_match('/^[A-Za-z0-9_$][A-Za-z0-9_$-]{0,63}$/D', (string) $config['database']) !== 1) {
            throw new RuntimeException('backup_connection_unsupported');
        }
        // Reject BAT/CMD/scripts, even on Windows. Only a native dump executable is configurable.
        if (!in_array(strtolower(basename(str_replace('\\', '/', $this->binary))), ['mysqldump', 'mysqldump.exe', 'mariadb-dump', 'mariadb-dump.exe'], true)) {
            throw new RuntimeException('backup_client_invalid');
        }
        $output = $store->create($name);
        $optionsName = 'credentials-' . bin2hex(random_bytes(12)) . '.cnf';
        $errorName = 'client-' . bin2hex(random_bytes(12)) . '.err';
        $credentials = null; $error = null; $process = null; $pipes = [];
        try {
            $credentials = $store->create($optionsName);
            $ini = self::optionFile($config);
            if (fwrite($credentials, $ini) !== strlen($ini) || !fflush($credentials)) throw new RuntimeException('backup_write_failed');
            fclose($credentials); $credentials = null;
            $error = $store->create($errorName);
            $arguments = [$this->binary, '--defaults-file=' . $store->path($optionsName),
                '--quick', '--hex-blob', '--routines', '--events', '--triggers', '--no-tablespaces',
                // Best-effort for nontransactional tables; never block the server with a global read lock.
                // Explicitly override client defaults and ignore the retired lock_tables policy.
                '--single-transaction', '--skip-lock-all-tables', '--skip-lock-tables'];
            $arguments[] = '--databases'; $arguments[] = $config['database'];
            $environment = getenv();
            foreach (['MYSQL_PWD', 'MYSQL_HOST', 'MYSQL_TCP_PORT', 'MYSQL_UNIX_PORT', 'MYSQL_TEST_LOGIN_FILE'] as $key) unset($environment[$key]);
            try {
                $process = proc_open($arguments, [0 => ['pipe', 'r'], 1 => $output, 2 => $error], $pipes, null, $environment,
                    ['bypass_shell' => true, 'suppress_errors' => true]);
            } catch (\Throwable) {
                // CI4 converts native-client startup warnings to exceptions; keep the public error sanitized.
                throw new RuntimeException('backup_client_failed');
            }
            if (!is_resource($process)) throw new RuntimeException('backup_client_failed');
            fclose($pipes[0]);
            $deadline = microtime(true) + max(1, min(86400, $this->timeout));
            do {
                $state = proc_get_status($process);
                if (!$state['running']) break;
                if (microtime(true) >= $deadline) throw new RuntimeException('backup_client_timeout');
                usleep(100000);
            } while (true);
            $exit = proc_close($process); $process = null;
            if (($state['exitcode'] >= 0 ? $state['exitcode'] : $exit) !== 0) throw new RuntimeException('backup_client_failed');
            fflush($output);
            if (function_exists('fsync') && !fsync($output)) throw new RuntimeException('backup_write_failed');
            if (fstat($output)['size'] <= 0) throw new RuntimeException('backup_client_failed');
        } finally {
            if (is_resource($process)) {
                proc_terminate($process);
                $deadline = microtime(true) + 2;
                while (proc_get_status($process)['running'] && microtime(true) < $deadline) usleep(100000);
                if (proc_get_status($process)['running']) proc_terminate($process, 9);
                proc_close($process);
            }
            foreach ([$credentials, $error, $output] as $handle) if (is_resource($handle)) fclose($handle);
            // stderr may contain server connection details: never return or log its contents.
            foreach ([$optionsName, $errorName] as $temporary) {
                $path = $store->path($temporary);
                if (is_file($path)) unlink($path);
            }
        }
    }
}
