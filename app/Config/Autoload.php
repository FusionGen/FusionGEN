<?php

namespace Config;

use CodeIgniter\Config\AutoloadConfig;

class Autoload extends AutoloadConfig
{
    public $psr4 = [
        APP_NAMESPACE => APPPATH,
        'FusionGen' => APPPATH . 'FusionGen',
    ];

    public $classmap = [];
    public $files = [APPPATH . 'Common.php'];
    public $helpers = [];
}
