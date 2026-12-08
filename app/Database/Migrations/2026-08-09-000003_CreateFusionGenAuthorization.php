<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class CreateFusionGenAuthorization extends Migration
{
    public function up(): void
    {
        // install/SQL/database.sql creates the existing acl_* data model.
        // Native CI4 repositories use it directly so GM and custom roles stay intact.
    }

    public function down(): void
    {
        // ACL data belongs to the CMS schema and is never removed by a CI4 rollback.
    }
}
