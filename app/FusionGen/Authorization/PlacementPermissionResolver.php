<?php

declare(strict_types=1);

namespace FusionGen\Authorization;

use CodeIgniter\Database\BaseConnection;
use FusionGen\Identity\IdentityService;
use Throwable;

/** Resolves all numeric menu or sidebox placement permissions in bounded batches. */
final class PlacementPermissionResolver
{
    public function __construct(
        private readonly BaseConnection $database,
        private readonly IdentityService $identity,
        private readonly int $guestGroupId,
        private readonly int $playerGroupId,
        private readonly int $ownerAccountId = 0,
    ) {
    }

    /**
     * @param list<mixed> $permissions
     * @return array<string, bool>
     */
    public function resolve(string $module, array $permissions): array
    {
        $permissions = $this->permissions($permissions);
        $decisions = array_fill_keys($permissions, false);
        if ($permissions === []) {
            return $decisions;
        }
        if (preg_match('/^[a-z][a-z0-9_]{0,79}$/D', $module) !== 1) {
            return $decisions;
        }

        try {
            $principal = $this->identity->current();
            if ($principal !== null && $principal->accountId === $this->ownerAccountId) {
                return array_fill_keys($permissions, true);
            }
            $groups = $this->groupPermissions(
                $module,
                $permissions,
                $principal?->accountId,
            );
        } catch (Throwable $exception) {
            log_message('error', 'Placement ACL could not be resolved: {message}', [
                'message' => $exception->getMessage(),
            ]);

            return $decisions;
        }

        foreach ($permissions as $permission) {
            $values = $groups[$permission] ?? [];
            $decisions[$permission] = $values !== []
                && !in_array(false, $values, true);
        }

        return $decisions;
    }

    /**
     * @param list<string> $permissions
     * @return array<string, list<bool>>
     */
    private function groupPermissions(
        string $module,
        array $permissions,
        ?int $accountId,
    ): array {
        $groups = $accountId === null
            ? [$this->guestGroupId]
            : $this->accountGroups($accountId);
        if ($accountId !== null && !in_array($this->playerGroupId, $groups, true)) {
            $groups[] = $this->playerGroupId;
        }

        $values = [];
        if ($groups !== []) {
            $rows = $this->database->table('acl_group_permissions')
                ->select('permission_name, value')
                ->whereIn('group_id', $groups)
                ->where('module', $module)
                ->whereIn('permission_name', $permissions)
                ->get()
                ->getResultArray();
            $this->collect($values, $rows);
        }

        return $values;
    }

    /** @return list<int> */
    private function accountGroups(int $accountId): array
    {
        $rows = $this->database->table('acl_account_groups')
            ->select('group_id')
            ->where('account_id', $accountId)
            ->get()
            ->getResultArray();

        return array_values(array_filter(
            array_unique(array_map(
                static fn (array $row): int => (int) ($row['group_id'] ?? 0),
                $rows,
            )),
            static fn (int $groupId): bool => $groupId > 0,
        ));
    }

    /**
     * @param array<string, list<bool>> $values
     * @param list<array<string, mixed>> $rows
     */
    private function collect(array &$values, array $rows): void
    {
        foreach ($rows as $row) {
            $permission = (string) ($row['permission_name'] ?? '');
            if ($permission === '') {
                continue;
            }

            $values[$permission][] = (bool) ($row['value'] ?? false);
        }
    }

    /** @param list<mixed> $permissions @return list<string> */
    private function permissions(array $permissions): array
    {
        $normalized = [];
        foreach ($permissions as $permission) {
            if (!is_string($permission)) {
                continue;
            }
            $permission = trim($permission);
            if (preg_match('/^[1-9][0-9]{0,9}$/D', $permission) === 1) {
                $normalized[] = $permission;
            }
        }

        return array_values(array_unique($normalized));
    }
}
