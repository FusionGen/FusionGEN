<?php

declare(strict_types=1);

namespace FusionGen\Updates;

use RuntimeException;

/** Update-owned maintenance marker independent from operator site configuration. */
final class UpdateMaintenanceMode
{
    public function __construct(private readonly string $markerPath)
    {
    }

    public function isEnabled(): bool
    {
        return is_file($this->markerPath) && !is_link($this->markerPath);
    }

    public function enable(string $version): void
    {
        if (preg_match('/^[0-9]+\.[0-9]+\.[0-9]+$/D', $version) !== 1) {
            throw new RuntimeException('The maintenance release version is invalid.');
        }
        if (is_link($this->markerPath) || (file_exists($this->markerPath) && !is_file($this->markerPath))) {
            throw new RuntimeException('The update maintenance marker is unsafe.');
        }
        $directory = dirname($this->markerPath);
        if (
            (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory))
            || is_link($directory)
        ) {
            throw new RuntimeException('Update maintenance mode could not be enabled.');
        }
        $temporary = tempnam($directory, 'fusiongen-maintenance-');
        if ($temporary === false) {
            throw new RuntimeException('Update maintenance mode could not be enabled.');
        }
        try {
            $contents = json_encode([
                'version' => $version,
                'startedAt' => time(),
            ], JSON_THROW_ON_ERROR) . PHP_EOL;
            if (
                file_put_contents($temporary, $contents, LOCK_EX) === false
                || !@rename($temporary, $this->markerPath)
            ) {
                throw new RuntimeException('Update maintenance mode could not be enabled.');
            }
            @chmod($this->markerPath, 0600);
        } finally {
            if (is_file($temporary)) {
                @unlink($temporary);
            }
        }
    }

    public function disable(): void
    {
        if (is_link($this->markerPath)) {
            throw new RuntimeException('The update maintenance marker is unsafe.');
        }
        if (is_file($this->markerPath) && !@unlink($this->markerPath)) {
            throw new RuntimeException('Update maintenance mode could not be disabled.');
        }
    }
}
