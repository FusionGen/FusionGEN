<?php

namespace Modules\Ucp\Config;

use Config\Authentication;
use Config\Database;
use Config\FusionGen;
use Config\MailSettings;
use Config\Site;
use FusionGen\Authentication\PasswordChanger;
use FusionGen\Authentication\RecoveryAccountRepository;
use FusionGen\Emulators\EmulatorRegistry;
use Modules\Ucp\Infrastructure\AvatarRepository;
use Modules\Ucp\Infrastructure\TotpQrCode;
use Modules\Ucp\Infrastructure\UcpAccountRepository;
use Modules\Ucp\Infrastructure\UcpCharacterReader;
use Modules\Ucp\Infrastructure\UcpConfiguration;
use Modules\Ucp\Infrastructure\UcpNavigationRepository;
use Modules\Ucp\Infrastructure\SecurityEmailPreferences;
use Modules\Ucp\Infrastructure\SecurityNotificationThrottle;
use Modules\Ucp\Services\AccountDataExportService;
use Modules\Ucp\Services\AccountErasureService;
use Modules\Ucp\Services\AccountSessionManager;
use Modules\Ucp\Services\SecurityNotificationService;
use Modules\Ucp\Services\UcpPageRenderer;
use Modules\Ucp\Services\UcpService;
use RuntimeException;

final class Services
{
    private static ?AvatarRepository $avatars = null;
    private static ?UcpAccountRepository $accounts = null;
    private static ?UcpCharacterReader $characters = null;
    private static ?UcpConfiguration $configuration = null;
    private static ?UcpNavigationRepository $navigation = null;
    private static ?UcpPageRenderer $pages = null;
    private static ?TotpQrCode $totpQrCode = null;
    private static ?UcpService $ucp = null;
    private static ?AccountSessionManager $accountSessions = null;
    private static ?AccountDataExportService $accountDataExport = null;
    private static ?AccountErasureService $accountErasure = null;
    private static ?SecurityNotificationService $securityNotifications = null;

    public static function configuration(
        bool $getShared = true,
    ): UcpConfiguration {
        if ($getShared && self::$configuration !== null) {
            return self::$configuration;
        }

        /** @var array<string, mixed> $settings */
        $settings = require __DIR__ . DIRECTORY_SEPARATOR . 'Settings.php';
        $settings['security_emails'] = require __DIR__ . '/SecurityEmails.php';
        $configuration = new UcpConfiguration($settings);
        if ($getShared) {
            self::$configuration = $configuration;
        }

        return $configuration;
    }

    public static function navigation(bool $getShared = true): UcpNavigationRepository
    {
        if ($getShared && self::$navigation !== null) {
            return self::$navigation;
        }

        $repository = new UcpNavigationRepository(
            Database::connect(),
            service('fusionDataCache'),
        );
        if ($getShared) {
            self::$navigation = $repository;
        }

        return $repository;
    }

    public static function accounts(bool $getShared = true): UcpAccountRepository
    {
        if ($getShared && self::$accounts !== null) {
            return self::$accounts;
        }

        $realm = service('realmRegistry')->authenticationRealm(
            config(Authentication::class)->realmId,
        );
        if ($realm === null) {
            throw new RuntimeException('UCP authentication realm is unavailable.');
        }
        $repository = new UcpAccountRepository(
            Database::connect(),
            Database::connect('account'),
            EmulatorRegistry::for($realm->emulator),
            config(FusionGen::class)->playerGroupId,
        );
        if ($getShared) {
            self::$accounts = $repository;
        }

        return $repository;
    }

    public static function avatars(bool $getShared = true): AvatarRepository
    {
        if ($getShared && self::$avatars !== null) {
            return self::$avatars;
        }

        $repository = new AvatarRepository(Database::connect());
        if ($getShared) {
            self::$avatars = $repository;
        }

        return $repository;
    }

    public static function characters(bool $getShared = true): UcpCharacterReader
    {
        if ($getShared && self::$characters !== null) {
            return self::$characters;
        }

        $reader = new UcpCharacterReader(
            service('realmRegistry'),
            service('realmCharacterDatabase'),
            service('fusionDataCache'),
        );
        if ($getShared) {
            self::$characters = $reader;
        }

        return $reader;
    }

    public static function pages(bool $getShared = true): UcpPageRenderer
    {
        if ($getShared && self::$pages !== null) {
            return self::$pages;
        }

        $renderer = new UcpPageRenderer(
            service('smartyRenderer'),
            service('themePageRenderer'),
            service('assetUrlGenerator'),
            service('moduleManager'),
            service('authorization'),
            self::navigation(),
            service('themeAccountSummaryReader'),
        );
        if ($getShared) {
            self::$pages = $renderer;
        }

        return $renderer;
    }

    public static function ucp(bool $getShared = true): UcpService
    {
        if ($getShared && self::$ucp !== null) {
            return self::$ucp;
        }

        $credentials = service('credentialVerifier');
        $service = new UcpService(
            self::accounts(),
            $credentials instanceof PasswordChanger ? $credentials : null,
            service('identity'),
            service('session'),
        );
        if ($getShared) {
            self::$ucp = $service;
        }

        return $service;
    }

    public static function accountErasure(
        bool $getShared = true,
    ): AccountErasureService {
        if ($getShared && self::$accountErasure !== null) {
            return self::$accountErasure;
        }

        $realm = service('realmRegistry')->authenticationRealm(
            config(Authentication::class)->realmId,
        );
        if ($realm === null) {
            throw new RuntimeException(
                'UCP authentication realm is unavailable.',
            );
        }

        $service = new AccountErasureService(
            Database::connect(),
            Database::connect('account'),
            EmulatorRegistry::for($realm->emulator),
            service('realmRegistry'),
            service('realmCharacterDatabase'),
            service('realmConsoleClient'),
            service('mailQueueRepository'),
        );
        if ($getShared) {
            self::$accountErasure = $service;
        }

        return $service;
    }

    public static function accountDataExport(
        bool $getShared = true,
    ): AccountDataExportService {
        if ($getShared && self::$accountDataExport !== null) {
            return self::$accountDataExport;
        }

        $realm = service('realmRegistry')->authenticationRealm(
            config(Authentication::class)->realmId,
        );
        if ($realm === null) {
            throw new RuntimeException(
                'UCP authentication realm is unavailable.',
            );
        }

        $service = new AccountDataExportService(
            Database::connect(),
            Database::connect('account'),
            EmulatorRegistry::for($realm->emulator),
            service('realmRegistry'),
            service('realmCharacterDatabase'),
        );
        if ($getShared) {
            self::$accountDataExport = $service;
        }

        return $service;
    }

    public static function totpQrCode(bool $getShared = true): TotpQrCode
    {
        if ($getShared && self::$totpQrCode !== null) {
            return self::$totpQrCode;
        }

        $qrCode = new TotpQrCode();
        if ($getShared) {
            self::$totpQrCode = $qrCode;
        }

        return $qrCode;
    }

    public static function accountSessions(
        bool $getShared = true,
    ): AccountSessionManager {
        if ($getShared && self::$accountSessions !== null) {
            return self::$accountSessions;
        }

        $manager = new AccountSessionManager(
            service('accountDeviceSessions'),
            module_service('auth', 'rememberTokens'),
        );
        if ($getShared) {
            self::$accountSessions = $manager;
        }

        return $manager;
    }

    public static function securityEmailPreferences(): SecurityEmailPreferences
    {
        return new SecurityEmailPreferences(Database::connect(), self::configuration());
    }

    public static function securityNotifications(
        bool $getShared = true,
    ): SecurityNotificationService {
        if ($getShared && self::$securityNotifications !== null) {
            return self::$securityNotifications;
        }

        $service = new SecurityNotificationService(
            service('queuedMailDispatcher'),
            service('emailTemplateRepository'),
            new RecoveryAccountRepository(
                Database::connect('account'),
                service('realmRegistry'),
                config(Authentication::class),
            ),
            service('accountSessionGuard'),
            new SecurityNotificationThrottle(Database::connect()),
            Database::connect(),
            self::configuration()->suspiciousAttemptNotificationCooldown,
            self::configuration()->securityEmailNotifications
                && config(Site::class)->hasSmtp
                && config(MailSettings::class)->sender !== '',
            site_url('ucp/security'),
            self::securityEmailPreferences(),
        );
        if ($getShared) {
            self::$securityNotifications = $service;
        }

        return $service;
    }
}
