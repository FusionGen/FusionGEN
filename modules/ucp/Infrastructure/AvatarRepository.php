<?php

namespace Modules\Ucp\Infrastructure;

use CodeIgniter\Database\BaseConnection;
use Throwable;

final class AvatarRepository
{
    public function __construct(private readonly BaseConnection $database)
    {
    }

    /** @return list<array{id: int, name: string, staff: bool}> */
    public function available(bool $includeStaff): array
    {
        try {
            $builder = $this->database
                ->table('avatars')
                ->select('id, avatar, staff')
                ->orderBy('id', 'ASC');
            if (!$includeStaff) {
                $builder->where('staff', 0);
            }
            $rows = $builder->get()->getResultArray();
        } catch (Throwable) {
            return [];
        }

        $avatars = [];
        foreach ($rows as $row) {
            $id = (int) ($row['id'] ?? 0);
            $name = $this->name((string) ($row['avatar'] ?? ''));
            if ($id <= 0 || $name === '') {
                continue;
            }
            $avatars[] = [
                'id' => $id,
                'name' => $name,
                'staff' => (int) ($row['staff'] ?? 0) === 1,
            ];
        }

        return $avatars;
    }

    public function select(int $accountId, int $avatarId, bool $allowStaff): bool
    {
        if ($accountId <= 0 || $avatarId <= 0) {
            return false;
        }

        try {
            $avatar = $this->database
                ->table('avatars')
                ->select('id, avatar, staff')
                ->where('id', $avatarId)
                ->limit(1)
                ->get()
                ->getRowArray();
            if (
                !is_array($avatar)
                || $this->name((string) ($avatar['avatar'] ?? '')) === ''
                || ((int) ($avatar['staff'] ?? 0) === 1 && !$allowStaff)
            ) {
                return false;
            }

            return $this->database
                ->table('account_data')
                ->where('id', $accountId)
                ->update(['avatar' => $avatarId]);
        } catch (Throwable) {
            return false;
        }
    }

    private function name(string $name): string
    {
        return preg_match(
            '/^(?:rookie_avatar_[1-9][0-9]*|staff_[1-9][0-9]*)\.(?:gif|jpe?g|png)$/',
            $name,
        ) === 1
            ? $name
            : '';
    }
}
