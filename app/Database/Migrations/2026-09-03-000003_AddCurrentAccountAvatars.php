<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class AddCurrentAccountAvatars extends Migration
{
    /** @var list<string> */
    private const AVATARS = [
        'staff_17.jpg',
        'staff_16.png',
        'staff_15.gif',
        'staff_18.gif',
        'staff_19.gif',
        'staff_20.gif',
        'staff_21.gif',
    ];

    public function up(): void
    {
        if (!$this->db->tableExists('avatars')) {
            return;
        }

        foreach (self::AVATARS as $avatar) {
            $exists = $this->db
                ->table('avatars')
                ->where('avatar', $avatar)
                ->limit(1)
                ->countAllResults() > 0;
            if ($exists) {
                continue;
            }

            $this->db->table('avatars')->insert([
                'avatar' => $avatar,
                'staff' => 1,
            ]);
        }
    }

    public function down(): void
    {
        if (!$this->db->tableExists('avatars')) {
            return;
        }

        $this->db
            ->table('avatars')
            ->whereIn('avatar', self::AVATARS)
            ->delete();
    }
}
