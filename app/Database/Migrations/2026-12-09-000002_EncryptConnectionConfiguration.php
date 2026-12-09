<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Forge;
use CodeIgniter\Database\Migration;
use FusionGen\Installation\ConnectionConfigurationWriter;

/** Local bootstrap protection; isolated v2 migrations must not rewrite the running installation. */
final class EncryptConnectionConfiguration extends Migration
{
    public function __construct(?Forge $forge = null, private readonly bool $protectLocalConfiguration = true)
    {
        parent::__construct($forge);
    }

    public function up(): void
    {
        if ($this->protectLocalConfiguration) {
            (new ConnectionConfigurationWriter(APPPATH . 'Config/connections.php'))->protect();
        }
    }

    public function down(): void
    {
        // A rollback must not restore plaintext credentials or remove an installation key.
    }
}
