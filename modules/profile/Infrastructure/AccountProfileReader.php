<?php

namespace Modules\Profile\Infrastructure;

use CodeIgniter\Cache\CacheInterface;
use CodeIgniter\Database\BaseConnection;
use Config\Authentication;
use FusionGen\Emulators\CoreDefinition;
use FusionGen\Emulators\EmulatorRegistry;
use FusionGen\Realms\RealmCharacterDatabase;
use FusionGen\Realms\RealmDescriptor;
use FusionGen\Realms\RealmRegistry;
use RuntimeException;
use Throwable;

/** Reads the existing CMS, account and realm character data without CI3 dependencies. */
final class AccountProfileReader
{
    private const CACHE_TTL = 300;
    private const MAX_CHARACTERS_PER_REALM = 100;

    public function __construct(
        private readonly BaseConnection $cms,
        private readonly BaseConnection $accounts,
        private readonly RealmRegistry $realms,
        private readonly RealmCharacterDatabase $characters,
        private readonly CacheInterface $cache,
    ) {
    }

    /**
     * @return array{
     *     account: array<string, mixed>,
     *     groups: list<string>,
     *     characters: list<array{
     *         realmId: int,
     *         realmName: string,
     *         characters: list<array<string, mixed>>
     *     }>
     * }|null
     */
    public function profile(int $accountId): ?array
    {
        if ($accountId <= 0) {
            return null;
        }

        $realms = $this->realms->all();
        $realmScope = hash('sha256', implode('|', array_map(
            static fn (RealmDescriptor $realm): string => $realm->cacheIdentity(),
            $realms,
        )));
        $key = 'profile_data_' . $accountId . '_' . $realmScope;
        $cached = $this->cache->get($key);
        if (is_array($cached) || $cached === '__missing__') {
            return $cached === '__missing__' ? null : $cached;
        }

        try {
            $authenticationRealm = $this->realms->authenticationRealm(
                config(Authentication::class)->realmId,
            );
            if ($authenticationRealm === null) {
                throw new RuntimeException(
                    'Authentication realm data is unavailable.',
                );
            }
            $definition = EmulatorRegistry::for($authenticationRealm->emulator);
            $accountRow = $this->accounts
                ->query($definition->query('get_account_id'), [$accountId])
                ->getRowArray();
            if (!is_array($accountRow)) {
                $this->cache->save($key, '__missing__', self::CACHE_TTL);

                return null;
            }
            $account = [
                'id' => (int) ($accountRow['id'] ?? 0),
                'username' => (string) ($accountRow['username'] ?? ''),
                'joindate' => (string) ($accountRow['joindate'] ?? ''),
            ];

            $cmsProfile = $this->cms
                ->table('account_data')
                ->select('nickname, location, avatar')
                ->where('id', $accountId)
                ->limit(1)
                ->get()
                ->getRowArray();
            $account['nickname'] =
                is_array($cmsProfile) &&
                is_string($cmsProfile['nickname'] ?? null) &&
                $cmsProfile['nickname'] !== ''
                    ? $cmsProfile['nickname']
                    : (string) ($account['username'] ?? '');
            $account['location'] =
                is_array($cmsProfile) &&
                is_string($cmsProfile['location'] ?? null) &&
                $cmsProfile['location'] !== ''
                    ? $cmsProfile['location']
                    : '';
            $account['avatar'] = is_array($cmsProfile)
                ? $this->avatar((int) ($cmsProfile['avatar'] ?? 0))
                : '';
            $account['banned'] = $this->banned($definition, $accountId);
        } catch (Throwable $exception) {
            throw new RuntimeException(
                'Account profile data is unavailable.',
                0,
                $exception,
            );
        }

        $profile = [
            'account' => $account,
            'groups' => $this->groups($accountId),
            'characters' => $this->characters($accountId, $realms),
        ];
        $this->cache->save($key, $profile, self::CACHE_TTL);

        return $profile;
    }

    private function banned(CoreDefinition $definition, int $accountId): bool
    {
        try {
            return $this->accounts
                ->query($definition->query('get_banned'), [$accountId])
                ->getRowArray() !== null;
        } catch (Throwable) {
            return false;
        }
    }

    private function avatar(int $avatarId): string
    {
        if ($avatarId <= 0) {
            return '';
        }

        try {
            $row = $this->cms
                ->table('avatars')
                ->select('avatar')
                ->where('id', $avatarId)
                ->limit(1)
                ->get()
                ->getRowArray();
        } catch (Throwable) {
            return '';
        }

        $avatar = is_array($row) ? (string) ($row['avatar'] ?? '') : '';

        return preg_match(
            '/^(?:rookie_avatar_[1-9][0-9]*|staff_[1-9][0-9]*)\.(?:gif|jpe?g|png)$/',
            $avatar,
        ) === 1
            ? $avatar
            : '';
    }

    /** @return list<string> */
    private function groups(int $accountId): array
    {
        try {
            $rows = $this->cms
                ->table('acl_account_groups AS membership')
                ->select('groups.name')
                ->join(
                    'acl_groups AS groups',
                    'groups.id = membership.group_id',
                )
                ->where('membership.account_id', $accountId)
                ->notLike('groups.name', 'account:', 'after')
                ->orderBy('groups.id', 'ASC')
                ->get()
                ->getResultArray();
        } catch (Throwable) {
            return [];
        }

        return array_values(
            array_filter(
                array_map(
                    static fn (array $row): string => trim(
                        (string) ($row['name'] ?? ''),
                    ),
                    $rows,
                ),
            ),
        );
    }

    /**
     * @param list<RealmDescriptor> $realms
     * @return list<array{realmId: int, realmName: string, characters: list<array<string, mixed>>}>
     */
    private function characters(int $accountId, array $realms): array
    {
        $result = [];
        foreach ($realms as $realm) {
            try {
                $definition = EmulatorRegistry::for($realm->emulator);
                $characters = $definition->table('characters');
                $rows = $this->characters
                    ->connection($realm)
                    ->query(
                        'SELECT ' .
                            $definition->column('characters', 'guid') .
                            ' AS guid, ' .
                            $definition->column('characters', 'name') .
                            ' AS name, ' .
                            $definition->column('characters', 'race') .
                            ' AS race, ' .
                            $definition->column('characters', 'class') .
                            ' AS class, ' .
                            $definition->column('characters', 'gender') .
                            ' AS gender, ' .
                            $definition->column('characters', 'level') .
                            ' AS level, ' .
                            $definition->column('characters', 'online') .
                            ' AS online, ' .
                            $definition->column('characters', 'money') .
                            " AS money
                     FROM {$characters}
                     WHERE " .
                            $definition->column('characters', 'account') .
                            ' = ?
                     ORDER BY ' .
                            $definition->column('characters', 'level') .
                            ' DESC, ' .
                            $definition->column('characters', 'name') .
                            ' ASC LIMIT ' . self::MAX_CHARACTERS_PER_REALM,
                        [$accountId],
                    )
                    ->getResultArray();
            } catch (Throwable) {
                // One unavailable realm must not hide the account profile or other realm characters.
                continue;
            }

            if ($rows !== []) {
                $result[] = [
                    'realmId' => $realm->id,
                    'realmName' => $realm->name,
                    'characters' => $rows,
                ];
            }
        }

        return $result;
    }
}
