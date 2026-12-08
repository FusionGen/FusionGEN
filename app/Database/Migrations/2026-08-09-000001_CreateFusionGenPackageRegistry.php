<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class CreateFusionGenPackageRegistry extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'package_type' => ['type' => 'VARCHAR', 'constraint' => 16],
            'package_slug' => ['type' => 'VARCHAR', 'constraint' => 120],
            'manifest_hash' => ['type' => 'CHAR', 'constraint' => 64, 'null' => true],
            'state' => ['type' => 'VARCHAR', 'constraint' => 16],
            'discovered_at' => ['type' => 'DATETIME'],
            'enabled_at' => ['type' => 'DATETIME', 'null' => true],
            'disabled_at' => ['type' => 'DATETIME', 'null' => true],
            'orphaned_at' => ['type' => 'DATETIME', 'null' => true],
            'created_at' => ['type' => 'DATETIME'],
            'updated_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['package_type', 'package_slug'], 'fg_package_identity');
        $this->forge->createTable('fg_package_installations', true);

        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'package_type' => ['type' => 'VARCHAR', 'constraint' => 16],
            'package_slug' => ['type' => 'VARCHAR', 'constraint' => 120],
            'source_path' => ['type' => 'VARCHAR', 'constraint' => 255],
            'public_path' => ['type' => 'VARCHAR', 'constraint' => 255],
            'mtime' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'size' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'content_hash' => ['type' => 'CHAR', 'constraint' => 64],
            'version' => ['type' => 'CHAR', 'constraint' => 12],
            'status' => ['type' => 'VARCHAR', 'constraint' => 16],
            'published_at' => ['type' => 'DATETIME'],
            'created_at' => ['type' => 'DATETIME'],
            'updated_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['package_type', 'package_slug', 'source_path'], 'fg_asset_source_identity');
        $this->forge->addKey(['package_type', 'package_slug'], false, false, 'fg_asset_package');
        $this->forge->createTable('fg_asset_registry', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('fg_asset_registry', true);
        $this->forge->dropTable('fg_package_installations', true);
    }
}
