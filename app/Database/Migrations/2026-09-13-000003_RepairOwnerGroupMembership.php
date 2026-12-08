<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use Config\Owner;

/** Repairs installations where legacy account grants created a hidden owner group. */
final class RepairOwnerGroupMembership extends Migration
{
    public function __construct(?\CodeIgniter\Database\Forge $forge = null, private readonly ?int $upgradeOwner = null)
    {
        parent::__construct($forge);
    }

    private const OWNER_GROUP_ID = 8;

    public function up(): void
    {
        if (
            !$this->db->tableExists('acl_groups')
            || !$this->db->tableExists('acl_account_groups')
        ) {
            return;
        }

        $ownerId = $this->upgradeOwner ?? config(Owner::class)->accountId;
        if ($ownerId <= 0) {
            return;
        }

        $ownerGroup = $this->db->table('acl_groups')
            ->select('id')
            ->where('id', self::OWNER_GROUP_ID)
            ->where('name', 'Owner')
            ->limit(1)
            ->get()
            ->getRowArray();
        if (!is_array($ownerGroup)) {
            return;
        }

        $this->db->transStart();
        $this->db->table('acl_account_groups')->ignore(true)->insert([
            'account_id' => $ownerId,
            'group_id' => self::OWNER_GROUP_ID,
        ]);
        $this->removePersonalGroup($ownerId);
        $this->db->transComplete();
    }

    public function down(): void
    {
        // The valid Owner membership is retained on rollback.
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
