<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Config\BaseConfig;

final class AdminSecurity extends BaseConfig
{
    public int $minimumPinLength = 6;
    public int $maximumPinLength = 12;
    public int $maximumAttempts = 5;
    public int $lockSeconds = 900;
    public int $idleTimeoutSeconds = 1800;
    public int $absoluteTimeoutSeconds = 28800;
}
