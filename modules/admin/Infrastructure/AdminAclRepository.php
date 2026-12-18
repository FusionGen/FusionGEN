<?php

declare(strict_types=1);

namespace Modules\Admin\Infrastructure;

use CodeIgniter\Database\BaseConnection;
use FusionGen\Localization\JsonTranslations;
use FusionGen\Localization\ManifestTextResolver;
use FusionGen\Modules\ModuleDiscovery;
use RuntimeException;

/** Manages direct group permissions and group memberships. */
final class AdminAclRepository
{
    private const OWNER_GROUP_ID = 8;

    public function __construct(
        private readonly BaseConnection $database,
        private readonly ModuleDiscovery $modules,
        private readonly int $guestGroupId,
        private readonly int $playerGroupId,
    ) {
    }

    /** @return list<array<string, mixed>> */
    public function groups(): array
    {
        return $this->database->table('acl_groups AS groups')
            ->select('groups.id, groups.name, groups.color, groups.description, COUNT(members.account_id) AS members')
            ->join('acl_account_groups AS members', 'members.group_id = groups.id', 'left')
            ->notLike('groups.name', 'account:', 'after')
            ->groupBy('groups.id, groups.name, groups.color, groups.description')
            ->orderBy('groups.id', 'ASC')
            ->get()
            ->getResultArray();
    }

    /** @param array{name: string, color: string, description: string} $values */
    public function saveGroup(?int $id, array $values): int
    {
        if ($id !== null) {
            $this->assertManageableGroup($id);
            $this->assertMutableGroup($id);
            $this->database->table('acl_groups')->where('id', $id)->update($values);

            return $id;
        }
        $this->database->table('acl_groups')->insert($values);

        return (int) $this->database->insertID();
    }

    public function deleteGroup(int $id): void
    {
        $this->assertManageableGroup($id);
        if ($this->isProtectedGroup($id)) {
            throw new RuntimeException((string) lang('Admin.protectedGroup'));
        }

        $this->database->table('acl_groups')->where('id', $id)->delete();
    }

    public function isProtectedGroup(int $id): bool
    {
        return in_array(
            $id,
            [self::OWNER_GROUP_ID, $this->guestGroupId, $this->playerGroupId],
            true,
        );
    }

    public function isImmutableGroup(int $id): bool
    {
        // System groups are deletion-protected, not read-only for ACLs or memberships.
        return false;
    }

    /** @return array<string, array<string, bool>> */
    public function groupAssignments(): array
    {
        $rows = $this->database->table('acl_group_permissions')
            ->select('group_id, module, permission_name, value')
            ->get()
            ->getResultArray();
        $assignments = [];
        foreach ($rows as $row) {
            $assignments[(string) $row['group_id']][
                (string) $row['module'] . '.' . (string) $row['permission_name']
            ] = (bool) $row['value'];
        }

        return $assignments;
    }

    /** @return list<array{module: string, name: string, id: string, description: string}> */
    public function permissions(string $locale = 'en'): array
    {
        $permissions = [];
        $known = [];
        foreach ($this->modules->discover() as $module) {
            foreach (($module['manifest']['permissions'] ?? []) as $name => $definition) {
                $permission = [
                    'module' => $module['slug'],
                    'name' => $name,
                    'id' => $module['slug'] . '.' . $name,
                    'description' => ManifestTextResolver::resolve(
                        $definition['description'] ?? null,
                        '',
                        $module['path'],
                        $locale,
                    ),
                ];
                $permissions[] = $permission;
                $known[$permission['id']] = true;
            }
        }

        $this->appendPagePermissions($permissions, $known, $locale);
        $this->appendPlacementPermissions(
            $permissions,
            $known,
            'menu',
            'menu',
            'name',
            'menuPermissionDescription',
            $locale,
        );
        $this->appendPlacementPermissions(
            $permissions,
            $known,
            'sideboxes',
            'sidebox',
            'displayName',
            'sideboxPermissionDescription',
            $locale,
        );

        usort($permissions, static fn (array $left, array $right): int => [
            $left['module'],
            $left['name'],
        ] <=> [
            $right['module'],
            $right['name'],
        ]);

        return $permissions;
    }

    /** @param list<string> $permissionIds */
    public function replaceGroupPermissions(int $groupId, array $permissionIds): void
    {
        $this->assertManageableGroup($groupId);
        $this->assertMutableGroup($groupId);
        $available = [];
        foreach ($this->permissions() as $permission) {
            $available[$permission['id']] = $permission;
        }

        $selected = [];
        foreach (array_unique($permissionIds) as $permissionId) {
            if (!isset($available[$permissionId])) {
                throw new RuntimeException('Unknown group permission.');
            }
            $selected[] = $available[$permissionId];
        }

        $this->database->transException(true)->transStart();
        $this->database->table('acl_group_permissions')->where('group_id', $groupId)->delete();
        foreach ($selected as $permission) {
            $this->database->table('acl_group_permissions')->insert([
                'group_id' => $groupId,
                'module' => $permission['module'],
                'permission_name' => $permission['name'],
                'value' => 1,
            ]);
        }
        $this->database->transComplete();
    }

    /** @return list<array<string, mixed>> */
    public function members(int $groupId): array
    {
        $this->assertManageableGroup($groupId);

        return $this->database->table('acl_account_groups AS membership')
            ->select('membership.account_id, profile.nickname')
            ->join('account_data AS profile', 'profile.id = membership.account_id', 'left')
            ->where('membership.group_id', $groupId)
            ->orderBy('profile.nickname', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function addMember(int $groupId, int $accountId): void
    {
        $this->assertManageableGroup($groupId);
        $this->assertMutableGroup($groupId);
        $exists = $this->database->table('account_data')->where('id', $accountId)->countAllResults() > 0;
        if (!$exists) {
            throw new RuntimeException('The account does not exist.');
        }
        $this->database->table('acl_account_groups')->ignore(true)->insert([
            'group_id' => $groupId,
            'account_id' => $accountId,
        ]);
    }

    public function removeMember(int $groupId, int $accountId): void
    {
        $this->assertManageableGroup($groupId);
        $this->assertMutableGroup($groupId);
        $this->database->table('acl_account_groups')
            ->where(['group_id' => $groupId, 'account_id' => $accountId])
            ->delete();
    }

    private function assertManageableGroup(int $groupId): void
    {
        if (
            $groupId <= 0
            || $this->database->table('acl_groups')
                ->where('id', $groupId)
                ->notLike('name', 'account:', 'after')
                ->countAllResults() !== 1
        ) {
            throw new RuntimeException('The permission group does not exist.');
        }
    }

    private function assertMutableGroup(int $groupId): void
    {
        if ($this->isImmutableGroup($groupId)) {
            throw new RuntimeException((string) lang('Admin.immutableGroup'));
        }
    }

    /**
     * @param list<array{module: string, name: string, id: string, description: string}> $permissions
     * @param array<string, bool> $known
     */
    private function appendPagePermissions(array &$permissions, array &$known, string $locale): void
    {
        if (!$this->database->tableExists('pages')) {
            return;
        }

        $pages = $this->database->table('pages')
            ->select('identifier, permission')
            ->where('permission !=', '')
            ->orderBy('identifier', 'ASC')
            ->get()
            ->getResultArray();
        foreach ($pages as $page) {
            $name = trim((string) ($page['permission'] ?? ''));
            $id = 'page.' . $name;
            if ($name === '' || isset($known[$id])) {
                continue;
            }
            $permissions[] = [
                'module' => 'page',
                'name' => $name,
                'id' => $id,
                'description' => (string) lang(
                    'Page.pageAccessPermission',
                    [(string) $page['identifier']],
                    $locale,
                ),
            ];
            $known[$id] = true;
        }
    }

    /**
     * @param list<array{module: string, name: string, id: string, description: string}> $permissions
     * @param array<string, bool> $known
     */
    private function appendPlacementPermissions(
        array &$permissions,
        array &$known,
        string $table,
        string $module,
        string $labelColumn,
        string $descriptionKey,
        string $locale,
    ): void {
        if (!$this->database->tableExists($table)) {
            return;
        }

        $rows = $this->database->table($table)
            ->select('id, ' . $labelColumn . ', permission')
            ->where('permission !=', '')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
        foreach ($rows as $row) {
            $name = trim((string) ($row['permission'] ?? ''));
            $id = $module . '.' . $name;
            if ($name === '' || isset($known[$id])) {
                continue;
            }
            $label = JsonTranslations::value((string) ($row[$labelColumn] ?? ''), $locale);
            $permissions[] = [
                'module' => $module,
                'name' => $name,
                'id' => $id,
                'description' => sprintf(
                    (string) lang('Admin.' . $descriptionKey),
                    $label !== '' ? $label : '#' . (int) $row['id'],
                ),
            ];
            $known[$id] = true;
        }
    }
}
