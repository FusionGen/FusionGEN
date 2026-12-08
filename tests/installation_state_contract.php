<?php

declare(strict_types=1);

use FusionGen\Installation\InstallationState;

require __DIR__ . '/../app/FusionGen/Installation/InstallationState.php';

$directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fusiongen-install-state-' . bin2hex(random_bytes(8));
$lock = $directory . DIRECTORY_SEPARATOR . 'installed.lock';

try {
    $state = new InstallationState($lock);
    if ($state->isInstalled()) {
        throw new RuntimeException('A new installation state must be unlocked.');
    }

    $state->markInstalled();
    if (!$state->isInstalled() || trim((string) file_get_contents($lock)) !== 'installed') {
        throw new RuntimeException('Installation completion must be persisted atomically.');
    }

    echo "Installation state contract passed.\n";
} finally {
    if (is_file($lock)) {
        unlink($lock);
    }
    if (is_dir($directory)) {
        rmdir($directory);
    }
}
