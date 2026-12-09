<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Config\BaseConfig;

final class AdminSecurity extends BaseConfig
{
    // Historical property names are retained for existing configuration overrides.
    public int $minimumPinLength = 8;
    public int $maximumPinLength = 128;
    public int $maximumAttempts = 5;
    public int $lockSeconds = 900;
    public int $idleTimeoutSeconds = 1800;
    public int $absoluteTimeoutSeconds = 28800;

    /** Existing credentials, including legacy numeric PINs, must remain usable. */
    public function credentialRules(bool $creating = true): string
    {
        return 'required|min_length[' . ($creating ? $this->minimumPinLength : 1)
            . ']|max_length[' . $this->maximumPinLength . ']';
    }
}
