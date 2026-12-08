<?php

namespace Modules\Page\Infrastructure;

use CodeIgniter\Database\BaseConnection;
use RuntimeException;
use Throwable;

/** Resolves and stores page-specific access exclusively through groups. */
final class PageAccessRepository
{
    private const MODULE = 'page';

    public function __construct(
        private readonly BaseConnection $db,
        private readonly int $guestGroupId,
        private readonly int $playerGroupId,
        private readonly int $ownerAccountId = 0,
    ) {
    }

    public function canView(string $permission, ?int $accountId): bool
    {
        if ($permission === '') {
            return false;
        }

        if ($accountId !== null && $accountId > 0 && $accountId === $this->ownerAccountId) {
            return true;
        }

        try {
            $groupIds = $accountId === null || $accountId <= 0
                ? [$this->guestGroupId]
                : $this->accountGroupIds($accountId);
            if ($groupIds === []) {
                return false;
            }

            $grants = $this->db->table('acl_group_permissions')
                ->select('value')
                ->whereIn('group_id', $groupIds)
                ->where('module', self::MODULE)
                ->where('permission_name', $permission)
                ->get()
                ->getResultArray();
        } catch (Throwable $exception) {
            log_message('error', 'Page permission resolution failed: {message}', [
                'message' => $exception->getMessage(),
            ]);

            return false;
        }

        $granted = false;
        foreach ($grants as $grant) {
            if (!(bool) $grant['value']) {
                return false;
            }

            $granted = true;
        }

        return $granted;
    }

    /** @return list<int> */
    public function groupIdsFor(string $permission): array
    {
        if ($permission === '') {
            return [];
        }

        return array_map(
            static fn (array $row): int => (int) $row['group_id'],
            $this->db->table('acl_group_permissions AS permissions')
                ->select('permissions.group_id')
                ->join('acl_groups AS groups', 'groups.id = permissions.group_id', 'inner')
                ->where('permissions.module', self::MODULE)
                ->where('permissions.permission_name', $permission)
                ->where('permissions.value', 1)
                ->notLike('groups.name', 'account:', 'after')
                ->orderBy('permissions.group_id', 'ASC')
                ->get()
                ->getResultArray(),
        );
    }

    /** @return list<array{id: int, name: string, color: string}> */
    public function groups(): array
    {
        return array_map(
            static fn (array $row): array => [
                'id' => (int) $row['id'],
                'name' => (string) $row['name'],
                'color' => (string) $row['color'],
            ],
            $this->db->table('acl_groups')
                ->select('id, name, color')
                ->notLike('name', 'account:', 'after')
                ->orderBy('id', 'ASC')
                ->get()
                ->getResultArray(),
        );
    }

    /** @param list<int> $groupIds */
    public function replaceGroups(string $permission, array $groupIds): void
    {
        $this->assertPermission($permission);
        $groupIds = array_values(array_unique($groupIds));
        if ($groupIds !== []) {
            $managedGroups = $this->db->table('acl_groups')
                ->whereIn('id', $groupIds)
                ->notLike('name', 'account:', 'after')
                ->countAllResults();
            if ($managedGroups !== count($groupIds)) {
                throw new RuntimeException((string) lang('Page.restrictedAccess'));
            }
        }
        $this->db->table('acl_group_permissions')
            ->where('module', self::MODULE)
            ->where('permission_name', $permission)
            ->delete();
        foreach ($groupIds as $groupId) {
            $this->db->table('acl_group_permissions')->insert([
                'group_id' => $groupId,
                'permission_name' => $permission,
                'module' => self::MODULE,
                'value' => 1,
            ]);
        }
    }

    public function deletePermissionIfUnused(string $permission): void
    {
        if ($permission === '' || $this->db->table('pages')->where('permission', $permission)->countAllResults() > 0) {
            return;
        }
        $this->db->table('acl_group_permissions')
            ->where('module', self::MODULE)
            ->where('permission_name', $permission)
            ->delete();
    }

    private function assertPermission(string $permission): void
    {
        if (preg_match('/^[a-z][a-z0-9_]{0,49}$/', $permission) !== 1) {
            throw new RuntimeException((string) lang('Page.accessSaveFailed'));
        }
    }

    /** @return list<int> */
    private function accountGroupIds(int $accountId): array
    {
        $groupIds = array_map(
            static fn (array $row): int => (int) $row['group_id'],
            $this->db->table('acl_account_groups')
                ->select('group_id')
                ->where('account_id', $accountId)
                ->get()
                ->getResultArray(),
        );
        $groupIds[] = $this->playerGroupId;

        return array_values(array_unique(array_filter(
            $groupIds,
            static fn (int $groupId): bool => $groupId > 0,
        )));
    }
}
