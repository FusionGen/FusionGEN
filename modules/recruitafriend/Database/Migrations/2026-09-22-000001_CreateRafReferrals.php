<?php

declare(strict_types=1);

namespace Modules\Recruitafriend\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Keeps new referrals in the CMS even when a core has no recruiter column. */
final class CreateRafReferrals extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'recruit_account_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'referrer_account_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'created_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('recruit_account_id', true);
        $this->forge->addKey('referrer_account_id');
        $this->forge->createTable('fg_raf_referrals', true);
    }

    public function down(): void
    {
        // Referral history is intentionally retained on rollback.
    }
}
