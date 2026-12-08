<?php

namespace FusionGen\Authentication;

use CodeIgniter\Database\BaseConnection;
use FusionGen\Identity\Principal;

/** Maps the optional CMS account profile to the identity stored in the CI4 session. */
final class CmsAccountProfileRepository implements AccountProfileReader
{
    public function __construct(private readonly BaseConnection $database)
    {
    }

    public function principalFor(int $accountId, string $username): Principal
    {
        $row = $this->profile($accountId);
        if (!is_array($row)) {
            $this->database->table('account_data')->ignore(true)->insert([
                'id' => $accountId,
                'vp' => 0,
                'dp' => 0,
                'total_votes' => 0,
                'location' => 'Unknown',
                'nickname' => $username,
                'language' => 'english',
                'avatar' => 1,
            ]);
            $row = $this->profile($accountId);
        }

        $nickname = is_array($row)
            && is_string($row['nickname'] ?? null)
            && $row['nickname'] !== ''
                ? $row['nickname']
                : $username;
        $language = is_array($row) && is_string($row['language'] ?? null)
            ? $row['language']
            : '';

        return new Principal(
            $accountId,
            $username,
            $nickname,
            $this->locale($language),
        );
    }

    /** @return array<string, mixed>|null */
    private function profile(int $accountId): ?array
    {
        $row = $this->database->table('account_data')
            ->select('nickname, language')
            ->where('id', $accountId)
            ->limit(1)
            ->get()
            ->getRowArray();

        return is_array($row) ? $row : null;
    }

    private function locale(string $language): string
    {
        return match (strtolower($language)) {
            'english', 'en' => 'en',
            'french', 'francais', 'fr' => 'fr',
            'spanish', 'espanol', 'es' => 'es',
            'romanian', 'romana', 'ro' => 'ro',
            'german', 'deutsch', 'de' => 'de',
            default => 'en',
        };
    }
}
