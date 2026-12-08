<?php

namespace FusionGen\Authorization;

use CodeIgniter\Database\BaseConnection;
use Throwable;

/** Resolves permissions exclusively through direct group grants. */
final class PermissionGrantRepository implements PermissionGrantReader
{
    /** @var array<int, array<string, bool>> */
    private array $grants = [];
    private bool $schemaErrorLogged = false;

    public function __construct(
        private readonly BaseConnection $db,
        private readonly int $guestGroupId,
        private readonly int $playerGroupId,
    ) {
    }

    public function grantFor(int $accountId, Permission $permission): ?bool
    {
        $this->grants[$accountId] ??= $this->loadGrants($accountId);

        return $this->grants[$accountId][$permission->id()] ?? null;
    }

    /** @return array<string, bool> */
    private function loadGrants(int $accountId): array
    {
        try {
            $groups = $accountId > 0
                ? $this->accountGroups($accountId)
                : [$this->guestGroupId];
            if ($accountId > 0 && !in_array($this->playerGroupId, $groups, true)) {
                $groups[] = $this->playerGroupId;
            }
            if ($groups === []) {
                return [];
            }

            $rows = $this->db->table('acl_group_permissions')
                ->select('module, permission_name, value')
                ->whereIn('group_id', $groups)
                ->get()
                ->getResultArray();
        } catch (Throwable $exception) {
            $this->reportSchemaError($exception);

            return [];
        }

        $grants = [];
        foreach ($rows as $row) {
            $key = $this->key($row);
            $value = (bool) $row['value'];
            $grants[$key] = isset($grants[$key])
                ? ($grants[$key] && $value)
                : $value;
        }

        return $grants;
    }

    /** @return list<int> */
    private function accountGroups(int $accountId): array
    {
        $rows = $this->db->table('acl_account_groups')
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

    /** @param array<string, mixed> $row */
    private function key(array $row): string
    {
        return (string) $row['module'] . '.' . (string) $row['permission_name'];
    }

    private function reportSchemaError(Throwable $exception): void
    {
        if ($this->schemaErrorLogged) {
            return;
        }

        log_message(
            'critical',
            'The group-permission schema is unavailable. Run the pending FusionGEN database migrations: {message}',
            ['message' => $exception->getMessage()],
        );
        $this->schemaErrorLogged = true;
    }
}
