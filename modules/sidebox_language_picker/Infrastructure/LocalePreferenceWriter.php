<?php

namespace Modules\SideboxLanguagePicker\Infrastructure;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Session\SessionInterface;
use FusionGen\Identity\IdentityService;
use InvalidArgumentException;
use Throwable;

/** Persists a selected locale in the CI4 session and CMS profile where available. */
final class LocalePreferenceWriter
{
    /** @var array<string, string> */
    private const CMS_LANGUAGE = [
        'en' => 'english',
        'fr' => 'french',
        'es' => 'spanish',
        'ro' => 'romanian',
        'de' => 'german',
    ];

    public function __construct(
        private readonly BaseConnection $database,
        private readonly IdentityService $identity,
        private readonly SessionInterface $session,
    ) {
    }

    public function save(string $locale): void
    {
        if (!array_key_exists($locale, self::CMS_LANGUAGE)) {
            throw new InvalidArgumentException('Locale is unsupported.');
        }

        $this->session->set('fusiongen_locale', $locale);
        $principal = $this->identity->current();
        if ($principal === null) {
            return;
        }

        try {
            $this->database->table('account_data')
                ->where('id', $principal->accountId)
                ->update(['language' => self::CMS_LANGUAGE[$locale]]);
        } catch (Throwable $exception) {
            log_message('error', 'CMS locale preference for account {account} could not be saved: {message}', [
                'account' => $principal->accountId,
                'message' => $exception->getMessage(),
            ]);
        }

        $this->identity->updateLocale($locale);
    }
}
