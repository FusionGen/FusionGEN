<?php

namespace FusionGen\Installation;

use FusionGen\Configuration\PhpArrayExporter;
use RuntimeException;

/** Writes the first owner identity atomically to private CI4 configuration. */
final class OwnerConfigurationWriter
{
    public function __construct(private readonly string $path)
    {
    }

    public function write(int $accountId, string $username): void
    {
        if ($accountId <= 0 || preg_match('/^[A-Za-z0-9]{4,32}$/', $username) !== 1) {
            throw new RuntimeException('Owner identity is invalid.');
        }
        if (is_link($this->path)) {
            throw new RuntimeException('Owner configuration must not be a symbolic link.');
        }

        $directory = dirname($this->path);
        if (!is_dir($directory) || !is_writable($directory)) {
            throw new RuntimeException('Owner configuration directory is not writable.');
        }
        $temporary = tempnam($directory, 'fusiongen-owner-');
        if ($temporary === false) {
            throw new RuntimeException('Owner configuration cannot be prepared.');
        }

        $contents = '<?php' . PHP_EOL . PHP_EOL . 'return ' . PhpArrayExporter::export([
            'accountId' => $accountId,
            'username' => $username,
        ]) . ';' . PHP_EOL;
        if (file_put_contents($temporary, $contents, LOCK_EX) === false) {
            if (is_file($temporary)) {
                unlink($temporary);
            }

            throw new RuntimeException('Owner configuration cannot be written.');
        }

        @chmod($temporary, 0600);
        $backup = null;
        if (is_file($this->path)) {
            $backup = $this->path . '.installer-backup-' . bin2hex(random_bytes(8));
            if (!rename($this->path, $backup)) {
                unlink($temporary);

                throw new RuntimeException('Existing owner configuration cannot be replaced.');
            }
        }

        if (!rename($temporary, $this->path)) {
            if ($backup !== null) {
                rename($backup, $this->path);
            }
            if (is_file($temporary)) {
                unlink($temporary);
            }

            throw new RuntimeException('Owner configuration cannot be written.');
        }
        if ($backup !== null && is_file($backup)) {
            unlink($backup);
        }

        @chmod($this->path, 0600);
    }
}
