<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/** Native authentication policy; database credentials stay in Database.php. */
class Authentication extends BaseConfig
{
    /**
     * Realm ID whose emulator authenticates the shared account database.
     * Zero preserves the legacy behaviour: use the lowest realm ID.
     */
    public int $realmId = 0;
}
