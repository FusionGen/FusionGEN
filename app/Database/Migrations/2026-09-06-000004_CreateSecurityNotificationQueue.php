<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class CreateSecurityNotificationQueue extends Migration
{
    private const TEMPLATE = 'security_notification.tpl';

    public function up(): void
    {
        if ($this->db->tableExists('email_templates')) {
            $exists = $this->db->table('email_templates')
                ->where('template_name', self::TEMPLATE)
                ->limit(1)
                ->countAllResults() > 0;
            if (!$exists) {
                $this->db->table('email_templates')->insert([
                    'template_name' => self::TEMPLATE,
                ]);
            }
        }
    }

    public function down(): void
    {
        if ($this->db->tableExists('email_templates')) {
            $this->db->table('email_templates')
                ->where('template_name', self::TEMPLATE)
                ->delete();
        }
    }
}
