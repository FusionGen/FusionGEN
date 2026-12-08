<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class FusionGen extends BaseConfig
{
    public string $modulesPath = ROOTPATH . 'modules';
    public string $themesPath = ROOTPATH . 'themes';
    public string $publicAssetsPath = ROOTPATH . 'public' . DIRECTORY_SEPARATOR . 'assets';
    public string $assetLockPath = WRITEPATH . 'locks' . DIRECTORY_SEPARATOR . 'assets';
    public string $smartyCompilePath = WRITEPATH . 'cache' . DIRECTORY_SEPARATOR . 'smarty';
    public string $loginRateLimitSecret = '';
    public int $loginFailureThreshold = 5;
    public int $loginBlockDuration = 900;
    public int $guestGroupId = 1;
    public int $playerGroupId = 2;

    public function __construct()
    {
        parent::__construct();
        $encryption = config(Encryption::class);
        if ($encryption instanceof Encryption && $encryption->key !== '') {
            $this->loginRateLimitSecret = hash_hkdf(
                'sha256',
                $encryption->key,
                32,
                'fusiongen-login-rate-limit',
            );
        }
    }
}
