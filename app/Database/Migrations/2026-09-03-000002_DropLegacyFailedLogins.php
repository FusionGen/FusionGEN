<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Removes the raw-IP CI3 login-attempt table replaced by fg_login_attempts. */
final class DropLegacyFailedLogins extends Migration
{
    public function up(): void
    {
        $this->forge->dropTable('failed_logins', true);
    }

    public function down(): void
    {
        // Raw IP login-attempt storage must not be recreated.
    }
}
