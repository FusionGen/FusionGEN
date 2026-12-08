<?php

namespace Modules\Ucp\Services;

use CodeIgniter\Session\SessionInterface;
use FusionGen\Authentication\PasswordChanger;
use FusionGen\Identity\IdentityService;
use Modules\Ucp\Domain\ProfileUpdateResult;
use Modules\Ucp\Infrastructure\UcpAccountRepository;

final class UcpService
{
    public function __construct(
        private readonly UcpAccountRepository $accounts,
        private readonly ?PasswordChanger $passwords,
        private readonly IdentityService $identity,
        private readonly SessionInterface $session,
    ) {
    }

    public function updateProfile(
        int $accountId,
        string $nickname,
        string $location,
        string $locale,
    ): ProfileUpdateResult {
        $result = $this->accounts->updateProfile(
            $accountId,
            $nickname,
            $location,
            $locale,
        );
        if ($result === ProfileUpdateResult::Updated) {
            $this->session->set('fusiongen_locale', $locale);
            $this->identity->updateProfile($nickname, $locale);
        }

        return $result;
    }

    public function changePassword(
        int $accountId,
        string $username,
        string $currentPassword,
        string $newPassword,
    ): bool {
        if (
            $this->passwords === null
            || !$this->passwords->changePassword(
                $accountId,
                $username,
                $currentPassword,
                $newPassword,
            )
        ) {
            return false;
        }

        // Credential changes invalidate the current authenticated session.
        $this->identity->signOut();

        return true;
    }

    public function changeExpansion(int $accountId, int $expansion): bool
    {
        return $this->accounts->updateExpansion($accountId, $expansion);
    }
}
