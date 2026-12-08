<?php

namespace FusionGen\Installation;

use RuntimeException;

/** Immutable install completion marker; no database access is needed to read it. */
final class InstallationState
{
    public function __construct(private readonly string $lockPath)
    {
    }

    public function isInstalled(): bool
    {
        return is_file($this->lockPath);
    }

    /** Called only after every installer step, migrations and bootstrap data succeed. */
    public function markInstalled(): void
    {
        $directory = dirname($this->lockPath);
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new RuntimeException('Installer lock directory cannot be created.');
        }

        $temporary = tempnam($directory, 'fusiongen-install-');
        if ($temporary === false || file_put_contents($temporary, "installed\n", LOCK_EX) === false || !rename($temporary, $this->lockPath)) {
            if (is_string($temporary) && is_file($temporary)) {
                unlink($temporary);
            }

            throw new RuntimeException('Installer completion marker cannot be written.');
        }
    }
}
