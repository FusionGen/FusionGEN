<?php

namespace Modules\Admin\Infrastructure;

use CodeIgniter\Database\BaseConnection;
use Config\Authentication;
use FusionGen\Emulators\CoreDefinition;
use FusionGen\Emulators\EmulatorRegistry;
use FusionGen\Realms\RealmRegistry;
use RuntimeException;

/** Core-aware account administration; every column comes from the selected emulator file. */
final class AdminAccountRepository
{
    public function __construct(
        private readonly BaseConnection $cms,
        private readonly BaseConnection $accounts,
        private readonly RealmRegistry $realms,
    ) {
    }

    /** @return list<array<string, mixed>> */
    public function search(string $term, int $offset, int $limit): array
    {
        $definition = $this->definition();
        $account = $definition->table('account');
        $id = $definition->column('account', 'id');
        $username = $definition->column('account', 'username');
        $email = $definition->column('account', 'email');
        $expansion = $definition->column('account', 'expansion');
        $builder = $this->accounts->table($account)
            ->select("{$id} AS id, {$username} AS username, {$email} AS email, {$expansion} AS expansion")
            ->orderBy($id, 'DESC')
            ->limit($limit, $offset);
        if ($term !== '') {
            $builder->groupStart()->like($username, $term, 'both', true, true)->orLike($email, $term, 'both', true, true);
            if (ctype_digit($term)) {
                $builder->orWhere($id, (int) $term);
            }
            $builder->groupEnd();
        }

        $rows = $builder->get()->getResultArray();
        if ($rows === []) {
            return [];
        }
        $profiles = $this->profiles(array_map(static fn (array $row): int => (int) $row['id'], $rows));
        foreach ($rows as &$row) {
            $row['profile'] = $profiles[(int) $row['id']] ?? [];
        }

        return $rows;
    }

    /** @param array<string, int|string> $values */
    public function update(int $accountId, array $values): void
    {
        $definition = $this->definition();
        $accountTable = $definition->table('account');
        $accountIdColumn = $definition->column('account', 'id');
        $exists = $this->accounts->table($accountTable)
            ->where($accountIdColumn, $accountId)
            ->countAllResults() > 0;
        if (!$exists) {
            throw new RuntimeException('The emulator account does not exist.');
        }

        $accountValues = [
            $definition->column('account', 'email') => $values['email'],
            $definition->column('account', 'expansion') => $values['expansion'],
        ];
        $updated = $this->accounts->table($accountTable)
            ->where($accountIdColumn, $accountId)
            ->update($accountValues);
        if (!$updated) {
            throw new RuntimeException('The emulator account could not be updated.');
        }
        $profile = [
            'nickname' => $values['nickname'],
            'language' => $values['language'],
            'vp' => $values['vp'],
            'dp' => $values['dp'],
        ];
        if ($this->cms->table('account_data')->where('id', $accountId)->countAllResults() === 0) {
            $this->cms->table('account_data')->insert(['id' => $accountId] + $profile);

            return;
        }
        $this->cms->table('account_data')->where('id', $accountId)->update($profile);
    }

    /** @param list<int> $accountIds
     *  @return array<int, array<string, mixed>>
     */
    private function profiles(array $accountIds): array
    {
        $rows = $this->cms->table('account_data')
            ->select('id, nickname, language, vp, dp')
            ->whereIn('id', $accountIds)
            ->get()
            ->getResultArray();
        $profiles = [];
        foreach ($rows as $row) {
            $profiles[(int) $row['id']] = $row;
        }

        return $profiles;
    }

    private function definition(): CoreDefinition
    {
        $realm = $this->realms->authenticationRealm(
            config(Authentication::class)->realmId,
        );
        if ($realm === null) {
            throw new RuntimeException('The authentication realm is unavailable.');
        }

        return EmulatorRegistry::for($realm->emulator);
    }
}
