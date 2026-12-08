<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;
use RuntimeException;

class Owner extends BaseConfig
{
    public int $accountId = 0;
    public string $username = '';

    public function __construct()
    {
        parent::__construct();
        $path = APPPATH . 'Config' . DIRECTORY_SEPARATOR . 'owner-config.php';
        if (!is_file($path)) {
            return;
        }

        $owner = require $path;
        if (!is_array($owner) || !is_int($owner['accountId'] ?? null) || !is_string($owner['username'] ?? null) || $owner['accountId'] <= 0 || $owner['username'] === '') {
            throw new RuntimeException('owner-config.php is invalid.');
        }

        $this->accountId = $owner['accountId'];
        $this->username = $owner['username'];
    }
}
