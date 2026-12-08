<?php

declare(strict_types=1);

namespace Modules\Teleport\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Adds localized grouping and a server-enforced level requirement. */
final class AddLocationSectionsAndLevels extends Migration
{
    private const DEFAULT_SECTION = '{"en":"General","fr":"Général","es":"General","ro":"General","de":"Allgemein"}';

    public function up(): void
    {
        if (!$this->db->tableExists('teleport_locations')) {
            return;
        }

        $fields = $this->db->getFieldNames('teleport_locations');
        if (!in_array('section', $fields, true)) {
            $this->forge->addColumn('teleport_locations', [
                'section' => [
                    'type' => 'TEXT',
                    'null' => true,
                    'after' => 'description',
                ],
            ]);
        }
        if (!in_array('required_level', $fields, true)) {
            $this->forge->addColumn('teleport_locations', [
                'required_level' => [
                    'type' => 'SMALLINT',
                    'constraint' => 5,
                    'unsigned' => true,
                    'default' => 1,
                    'after' => 'required_faction',
                ],
            ]);
        }

        $this->db->table('teleport_locations')
            ->groupStart()
            ->where('section', null)
            ->orWhere('section', '')
            ->groupEnd()
            ->update(['section' => self::DEFAULT_SECTION]);
    }

    public function down(): void
    {
        if (!$this->db->tableExists('teleport_locations')) {
            return;
        }

        $fields = $this->db->getFieldNames('teleport_locations');
        if (in_array('required_level', $fields, true)) {
            $this->forge->dropColumn('teleport_locations', 'required_level');
        }
        if (in_array('section', $fields, true)) {
            $this->forge->dropColumn('teleport_locations', 'section');
        }
    }
}
