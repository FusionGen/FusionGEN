<?php

namespace FusionGen\Installation;

use CodeIgniter\Database\BaseConnection;
use FusionGen\Modules\ModuleDiscovery;

/** Adds the initial owner to the Owner group and grants that group every permission. */
final class OwnerPermissionBootstrapper
{
    private const OWNER_GROUP_ID = 8;

    public function __construct(
        private readonly BaseConnection $db,
        private readonly ModuleDiscovery $modules,
    ) {
    }

    public function grantAll(int $accountId): void
    {
        if ($accountId <= 0) {
            throw new \RuntimeException('Owner account ID is invalid.');
        }

        $group = $this->db->table('acl_groups')
            ->select('id')
            ->where('id', self::OWNER_GROUP_ID)
            ->where('name', 'Owner')
            ->limit(1)
            ->get()
            ->getRowArray();
        $groupId = (int) ($group['id'] ?? 0);
        if ($groupId <= 0) {
            throw new \RuntimeException('Owner permission group is unavailable.');
        }

        $this->db->table('acl_account_groups')->ignore(true)->insert([
            'account_id' => $accountId,
            'group_id' => $groupId,
        ]);
        foreach ($this->modules->discover() as $module) {
            $permissions = $module['manifest']['permissions'] ?? [];
            if (!is_array($permissions)) {
                continue;
            }
            foreach (array_keys($permissions) as $permission) {
                $where = [
                    'group_id' => $groupId,
                    'module' => $module['slug'],
                    'permission_name' => $permission,
                ];
                $table = $this->db->table('acl_group_permissions');
                $existing = $table->where($where)->get()->getRowArray();
                if ($existing === null) {
                    $table->insert($where + ['value' => 1]);
                    continue;
                }

                $this->db->table('acl_group_permissions')->where($where)->update(['value' => 1]);
            }
        }

        $this->removePersonalGroup($accountId);
    }

    private function removePersonalGroup(int $accountId): void
    {
        $personalGroup = $this->db->table('acl_groups')
            ->select('id')
            ->where('name', 'account:' . $accountId)
            ->limit(1)
            ->get()
            ->getRowArray();
        $groupId = (int) ($personalGroup['id'] ?? 0);
        if ($groupId <= 0) {
            return;
        }

        if ($this->db->tableExists('acl_group_permissions')) {
            $this->db->table('acl_group_permissions')->where('group_id', $groupId)->delete();
        }
        $this->db->table('acl_account_groups')->where('group_id', $groupId)->delete();
        $this->db->table('acl_groups')->where('id', $groupId)->delete();
    }
}
