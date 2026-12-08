<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;

/** Renames the moderation package to GM without losing ACL or package state. */
final class RenameModModuleToGm extends Migration
{
    public function __construct(?\CodeIgniter\Database\Forge $forge = null, private readonly bool $removeAssets = true)
    {
        parent::__construct($forge);
    }

    /** @var array<string, list<string>> */
    private const ACL_TABLES = [
        'acl_roles' => ['name'],
        'acl_roles_permissions' => ['role_name', 'permission_name'],
        'acl_group_roles' => ['group_id', 'role_name'],
        'acl_account_roles' => ['account_id', 'role_name'],
        'acl_account_permissions' => ['account_id', 'permission_name'],
    ];

    public function up(): void
    {
        foreach (self::ACL_TABLES as $table => $identityFields) {
            $this->renameAclNamespace($table, $identityFields);
        }
        $this->renameNavigation();
        $this->renamePackageInstallation();
        $this->renameAssetRecords();
        if ($this->removeAssets) {
            $this->removePublishedModAssets();
        }
    }

    public function down(): void
    {
        // A downgrade would reintroduce the retired module identity.
    }

    /** @param list<string> $identityFields */
    private function renameAclNamespace(string $table, array $identityFields): void
    {
        if (!$this->db->tableExists($table)) {
            return;
        }

        $legacyRows = $this->db->table($table)
            ->select('*')
            ->where('module', 'mod')
            ->get()
            ->getResultArray();
        foreach ($legacyRows as $legacyRow) {
            $identity = ['module' => 'gm'];
            foreach ($identityFields as $field) {
                $identity[$field] = $legacyRow[$field];
            }

            $target = $this->db->table($table)
                ->select('*')
                ->where($identity)
                ->get()
                ->getRowArray();
            if (!is_array($target)) {
                $this->db->table($table)->insert(array_replace($legacyRow, ['module' => 'gm']));
            } elseif (array_key_exists('value', $legacyRow)) {
                $this->db->table($table)->where($identity)->update([
                    'value' => min((int) $target['value'], (int) $legacyRow['value']),
                ]);
            }
        }

        $this->db->table($table)->where('module', 'mod')->delete();
    }

    private function renameNavigation(): void
    {
        if (!$this->db->tableExists('menu_ucp')) {
            return;
        }

        $name = json_encode([
            'en' => 'Game Master',
            'fr' => 'Maître de jeu',
            'es' => 'Game Master',
            'ro' => 'Game Master',
            'de' => 'Game Master',
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $this->db->table('menu_ucp')->where('link', 'mod')->update([
            'name' => $name,
            'link' => 'gm',
        ]);
        $this->db->table('menu_ucp')->where('permissionModule', 'mod')->update([
            'permissionModule' => 'gm',
        ]);
    }

    private function renamePackageInstallation(): void
    {
        if (!$this->db->tableExists('fg_package_installations')) {
            return;
        }

        $legacy = $this->packageInstallation('mod');
        if ($legacy === null) {
            return;
        }
        $target = $this->packageInstallation('gm');
        $state = $this->preservedState($legacy, $target);
        $values = [
            'state' => $state,
            'orphaned_at' => null,
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ];
        if ($target === null) {
            $this->db->table('fg_package_installations')
                ->where('id', $legacy['id'])
                ->update(['package_slug' => 'gm'] + $values);

            return;
        }

        if ($state === 'enabled' && empty($target['enabled_at'])) {
            $values['enabled_at'] = $legacy['enabled_at'] ?? gmdate('Y-m-d H:i:s');
            $values['disabled_at'] = null;
        }
        $this->db->table('fg_package_installations')
            ->where('id', $target['id'])
            ->update($values);
        $this->db->table('fg_package_installations')->where('id', $legacy['id'])->delete();
    }

    /** @return array<string, mixed>|null */
    private function packageInstallation(string $slug): ?array
    {
        $row = $this->db->table('fg_package_installations')
            ->select('*')
            ->where('package_type', 'module')
            ->where('package_slug', $slug)
            ->get()
            ->getRowArray();

        return is_array($row) ? $row : null;
    }

    /**
     * @param array<string, mixed> $legacy
     * @param array<string, mixed>|null $target
     */
    private function preservedState(array $legacy, ?array $target): string
    {
        if (($target['state'] ?? null) === 'enabled' || $this->wasEnabled($legacy)) {
            return 'enabled';
        }
        if (($legacy['state'] ?? null) === 'disabled') {
            return 'disabled';
        }

        return (string) ($target['state'] ?? $legacy['state'] ?? 'discovered');
    }

    /** @param array<string, mixed> $record */
    private function wasEnabled(array $record): bool
    {
        return ($record['state'] ?? null) === 'enabled'
            || (
                ($record['state'] ?? null) === 'orphaned'
                && !empty($record['enabled_at'])
                && empty($record['disabled_at'])
            );
    }

    private function renameAssetRecords(): void
    {
        if (!$this->db->tableExists('fg_asset_registry')) {
            return;
        }

        $records = $this->db->table('fg_asset_registry')
            ->select('*')
            ->where('package_type', 'module')
            ->where('package_slug', 'mod')
            ->get()
            ->getResultArray();
        foreach ($records as $record) {
            $target = $this->db->table('fg_asset_registry')
                ->select('*')
                ->where('package_type', 'module')
                ->where('package_slug', 'gm')
                ->where('source_path', $record['source_path'])
                ->get()
                ->getRowArray();
            if (is_array($target)) {
                $this->db->table('fg_asset_registry')->where('id', $record['id'])->delete();
                continue;
            }
            $publicPath = preg_replace(
                '~^assets/modules/mod/~',
                'assets/modules/gm/',
                (string) $record['public_path'],
            );
            if (!is_string($publicPath)) {
                throw new RuntimeException('The GM asset path could not be normalized.');
            }
            $this->db->table('fg_asset_registry')->where('id', $record['id'])->update([
                'package_slug' => 'gm',
                'public_path' => $publicPath,
            ]);
        }
    }

    private function removePublishedModAssets(): void
    {
        if (!defined('FCPATH')) {
            return;
        }
        $root = realpath(FCPATH . 'assets' . DIRECTORY_SEPARATOR . 'modules');
        $target = $root === false
            ? false
            : realpath($root . DIRECTORY_SEPARATOR . 'mod');
        if ($root === false || $target === false) {
            return;
        }
        $prefix = rtrim($root, '\\/') . DIRECTORY_SEPARATOR;
        if (!str_starts_with($target, $prefix) || basename($target) !== 'mod') {
            throw new RuntimeException('The retired module asset path escaped its public directory.');
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($target, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($iterator as $entry) {
            if (!$entry instanceof SplFileInfo) {
                continue;
            }
            if ($entry->isLink() || $entry->isFile()) {
                $this->removeFile($entry->getPathname());
                continue;
            }

            $this->removeDirectory($entry->getPathname());
        }
        $this->removeDirectory($target);
    }

    private function removeFile(string $path): void
    {
        if (@unlink($path)) {
            return;
        }

        log_message('warning', 'Could not remove retired module asset file: {path}', ['path' => $path]);
    }

    private function removeDirectory(string $path): void
    {
        if (!is_dir($path) || @rmdir($path)) {
            return;
        }

        log_message('warning', 'Could not remove retired module asset directory: {path}', ['path' => $path]);
    }
}
