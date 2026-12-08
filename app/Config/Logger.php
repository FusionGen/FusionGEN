<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;
use CodeIgniter\Log\Handlers\FileHandler;

class Logger extends BaseConfig
{
    public $threshold = (ENVIRONMENT === 'production') ? 4 : 9;
    public string $dateFormat = 'Y-m-d H:i:s';
    public array $handlers = [
        FileHandler::class => [
            'handles' => ['critical', 'alert', 'emergency', 'debug', 'error', 'info', 'notice', 'warning'],
            'fileExtension' => '',
            // Logs can contain paths, identifiers and exception context.
            // Keep them readable only by the PHP process owner.
            'filePermissions' => 0600,
            'path' => '',
        ],
    ];
}
