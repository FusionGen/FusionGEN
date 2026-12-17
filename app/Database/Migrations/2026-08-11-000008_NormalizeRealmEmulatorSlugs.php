<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Moves provisional native slugs to the canonical emulator filenames. */
final class NormalizeRealmEmulatorSlugs extends Migration
{
    private const SLUGS = [
        'azerothcore_soap' => 'azerothcore',
        'azerothcore_sph_soap' => 'azerothcore_old',
        'cmangos_soap' => 'cmangos',
        'mangos_zero_sph_soap' => 'mangos_zero',
        'mangos_one_two_sph_soap' => 'mangos_one_two',
        'mangos_three_sph_soap' => 'mangos_three',
        'mop_soap' => 'skyfire_old',
        'trinity_legion_soap' => 'trinity_legion',
        'trinity_rbac_soap' => 'trinity',
        'trinity_rbac_df_soap' => 'trinity_df',
        'trinity_rbac_sl_soap' => 'trinity_sl',
    ];

    public function up(): void
    {
        if (!$this->db->tableExists('realms')) {
            return;
        }

        foreach (self::SLUGS as $old => $current) {
            $this->db->table('realms')->where('emulator', $old)->update(['emulator' => $current]);
        }
    }

    public function down(): void
    {
        // Current emulator slugs are canonical and are not restored to provisional names.
    }
}
