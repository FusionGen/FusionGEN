<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Config\BaseService;
use Config\Authentication;
use Config\FusionGen;
use Config\MailSettings;
use Config\Site;
use FusionGen\Audit\AccountActivityLogger;
use FusionGen\Audit\AccountActivityRepository;
use FusionGen\Audit\CmsAuditLogger;
use FusionGen\Administration\AdminAccessSession;
use FusionGen\Administration\AdminPinHasher;
use FusionGen\Administration\AdminPinRateLimiter;
use FusionGen\Administration\AdminPinRepository;
use FusionGen\Administration\AdminPinService;
use FusionGen\Assets\AssetRegistryRepository;
use FusionGen\Assets\AssetSynchronizer;
use FusionGen\Assets\AssetUrlGenerator;
use FusionGen\Assets\AssetMinifier;
use FusionGen\Caching\FusionGenDataCache;
use FusionGen\Captcha\CaptchaManager;
use FusionGen\Captcha\FusionCaptchaChallenge;
use FusionGen\Captcha\HttpCaptchaSiteverifyClient;
use FusionGen\Email\EmailLogRepository;
use FusionGen\Email\EmailTemplateRenderer;
use FusionGen\Email\EmailTemplateRepository;
use FusionGen\Email\FusionMailDispatcher;
use FusionGen\Email\MailQueuePayloadCipher;
use FusionGen\Email\MailQueueProcessor;
use FusionGen\Email\MailQueueRepository;
use FusionGen\Email\MailQueueScheduler;
use FusionGen\Email\QueuedMailDispatcher;
use FusionGen\Authentication\AccountSessionGuard;
use FusionGen\Authentication\AccountDeviceSessionRegistry;
use FusionGen\Authentication\AccountSessionVersionRepository;
use FusionGen\Authentication\AuthenticationPasswordPolicy;
use FusionGen\Authentication\AuthenticationRequiredResponder;
use FusionGen\Authentication\CmsAccountProfileRepository;
use FusionGen\Authentication\CredentialVerifier;
use FusionGen\Authentication\EmulatorAccountCredentials;
use FusionGen\Authentication\LoginAttemptRepository;
use FusionGen\Authentication\LoginAttemptStore;
use FusionGen\Authentication\LoginRateLimiter;
use FusionGen\Authentication\PasswordRecoveryRepository;
use FusionGen\Authentication\RecoveryAccountRepository;
use FusionGen\Authentication\UnavailableCredentialVerifier;
use FusionGen\Authorization\AuthorizationDeniedResponder;
use FusionGen\Authorization\AuthorizationService;
use FusionGen\Authorization\ManifestPermissionDefinitionRepository;
use FusionGen\Authorization\PermissionDefinitionReader;
use FusionGen\Authorization\PermissionGrantReader;
use FusionGen\Authorization\PermissionGrantRepository;
use FusionGen\Emulators\EmulatorRegistry;
use FusionGen\Identity\Ci4IdentitySession;
use FusionGen\Identity\IdentityService;
use FusionGen\Http\BoundedCURLRequest;
use FusionGen\Localization\ClientLanguageRegistry;
use FusionGen\Installation\AuthenticationSchemaDetector;
use FusionGen\Installation\CmsSchemaInstaller;
use FusionGen\Installation\CmsSchemaVerifier;
use FusionGen\Installation\ConnectionConfigurationWriter;
use FusionGen\Installation\DatabaseConnectionTester;
use FusionGen\Installation\InstallationState;
use FusionGen\Installation\InstallerPreflight;
use FusionGen\Installation\InstallerRealmRepository;
use FusionGen\Installation\NativeMigrationInstaller;
use FusionGen\Installation\OwnerBootstrapper;
use FusionGen\Installation\OwnerConfigurationWriter;
use FusionGen\Installation\OwnerPermissionBootstrapper;
use FusionGen\Installation\InstallationFinalizer;
use FusionGen\Installation\FusionConfigurationWriter;
use FusionGen\Installation\SqlStatementReader;
use FusionGen\Modules\CurrentModuleResolver;
use FusionGen\Modules\ModuleDiscovery;
use FusionGen\Modules\ModuleAutoloader;
use FusionGen\Modules\ModuleArchiveInstaller;
use FusionGen\Modules\ModuleConfigurationManager;
use FusionGen\Modules\ModuleManager;
use FusionGen\Modules\ModuleMigrationManager;
use FusionGen\Modules\ModuleRuntimeRegistry;
use FusionGen\Modules\ModuleServiceRegistry;
use FusionGen\Modules\Routes\ModuleRouteRegistrar;
use FusionGen\Packages\Ci4ManifestValidator;
use FusionGen\Packages\ManifestValidator;
use FusionGen\Packages\PackageDiscoveryCache;
use FusionGen\Packages\PackageInstallationRepository;
use FusionGen\Packages\PlatformRequirementChecker;
use FusionGen\Rendering\ErrorPageRenderer;
use FusionGen\Rendering\SmartyRenderer;
use FusionGen\Security\CmsHtmlSanitizer;
use FusionGen\Realms\RealmCharacterDatabase;
use FusionGen\Realms\RealmCharacterProfileReader;
use FusionGen\Realms\RealmConsoleClient;
use FusionGen\Realms\RealmConsoleTransport;
use FusionGen\Realms\RealmCredentialCipher;
use FusionGen\Realms\RealmDatabaseEndpointGuard;
use FusionGen\Realms\HonorableKillReader;
use FusionGen\Realms\RealmOnlinePlayerReader;
use FusionGen\Realms\RealmRegistry;
use FusionGen\Realms\RealmSchemaDiagnostic;
use FusionGen\Realms\RealmStatusReader;
use FusionGen\Realms\RealmItemTemplateReader;
use FusionGen\Realms\RealmWorldDatabase;
use FusionGen\Wow\WowCatalog;
use FusionGen\Wow\SpellTextReader;
use FusionGen\Wow\ItemIconResolver;
use FusionGen\Wow\CmsItemTemplateRepository;
use FusionGen\Wow\WowheadItemDataClient;
use FusionGen\Sideboxes\SideboxAccessPolicy;
use FusionGen\Sideboxes\SideboxRenderer;
use FusionGen\Sideboxes\SideboxRepository;
use FusionGen\Themes\ModulePageAssetResolver;
use FusionGen\Themes\ThemeAccountSummaryReader;
use FusionGen\Themes\ThemeAnalytics;
use FusionGen\Themes\ThemeArea;
use FusionGen\Themes\ThemeDiscovery;
use FusionGen\Themes\ThemeLanguageAutoloader;
use FusionGen\Themes\ThemePageRenderer;
use FusionGen\Themes\ThemeManager;
use FusionGen\Themes\ThemeModuleViewResolver;
use FusionGen\Themes\ThemeNavigationRepository;
use FusionGen\Themes\ThemeNavigationAccessPolicy;
use FusionGen\Themes\ThemeSliderRepository;
use FusionGen\Themes\ThemeVoteReminder;
use FusionGen\Updates\UpdateMaintenanceMode;

class Services extends BaseService
{
    private static function fusionGenConfiguration(): FusionGen
    {
        $config = config(FusionGen::class);

        return $config instanceof FusionGen ? $config : new FusionGen();
    }

    private static function packageMetadataValidationSeconds(): int
    {
        if (PHP_SAPI === 'cli') {
            return 0;
        }

        $path = trim(static::request()->getUri()->getPath(), '/');
        foreach (['admin/modules', 'admin/theme', 'admin/updates'] as $adminPath) {
            if ($path === $adminPath || str_starts_with($path, $adminPath . '/')) {
                return 0;
            }
        }

        return ENVIRONMENT === 'development' ? 5 : 300;
    }

    public static function errorPageRenderer(
        bool $getShared = true,
    ): ErrorPageRenderer {
        if ($getShared) {
            return static::getSharedInstance('errorPageRenderer');
        }

        return new ErrorPageRenderer(
            static::smartyRenderer(),
            static::themePageRenderer(),
        );
    }

    public static function authenticationRequiredResponder(
        bool $getShared = true,
    ): AuthenticationRequiredResponder {
        if ($getShared) {
            return static::getSharedInstance('authenticationRequiredResponder');
        }

        return new AuthenticationRequiredResponder(
            static::errorPageRenderer(),
        );
    }

    public static function authorizationDeniedResponder(
        bool $getShared = true,
    ): AuthorizationDeniedResponder {
        if ($getShared) {
            return static::getSharedInstance('authorizationDeniedResponder');
        }

        return new AuthorizationDeniedResponder(
            static::errorPageRenderer(),
        );
    }

    /** Optional CMS data cache; framework and operational caches remain independent. */
    public static function fusionDataCache(bool $getShared = true): FusionGenDataCache
    {
        if ($getShared) {
            return static::getSharedInstance('fusionDataCache');
        }

        return new FusionGenDataCache(
            static::cache(),
            config(Site::class)->cacheEnabled,
        );
    }

    public static function cmsHtmlSanitizer(bool $getShared = true): CmsHtmlSanitizer
    {
        if ($getShared) {
            return static::getSharedInstance('cmsHtmlSanitizer');
        }

        return new CmsHtmlSanitizer(
            static::fusionDataCache(),
            WRITEPATH . 'cache' . DIRECTORY_SEPARATOR . 'htmlpurifier',
        );
    }

    /** Shared provider selector with a fresh, fail-closed HTTP verification client. */
    public static function captchaManager(bool $getShared = true): CaptchaManager
    {
        if ($getShared) {
            return static::getSharedInstance('captchaManager');
        }

        return new CaptchaManager(
            config(Site::class),
            new HttpCaptchaSiteverifyClient(
                static::boundedCurlRequest(false),
            ),
            static::fusionCaptchaChallenge(),
        );
    }

    /** HTTPS-only client that aborts oversized responses during transfer. */
    public static function boundedCurlRequest(
        bool $getShared = true,
    ): BoundedCURLRequest {
        if ($getShared) {
            return static::getSharedInstance('boundedCurlRequest');
        }

        $app = config(App::class);

        return new BoundedCURLRequest(
            $app,
            new \CodeIgniter\HTTP\URI(),
            new \CodeIgniter\HTTP\Response($app),
        );
    }

    public static function fusionCaptchaChallenge(
        bool $getShared = true,
    ): FusionCaptchaChallenge {
        if ($getShared) {
            return static::getSharedInstance('fusionCaptchaChallenge');
        }

        $key = config(Encryption::class)->key;
        if ($key === '') {
            throw new \RuntimeException('FusionCaptcha requires the installation encryption key.');
        }

        return new FusionCaptchaChallenge(
            static::session(),
            static::cache(),
            config(Site::class),
            hash_hkdf('sha256', $key, 32, 'fusiongen-fusion-captcha'),
        );
    }

    /** Cross-module CMS audit log; module-local services remain auto-discovered. */
    public static function cmsAuditLogger(bool $getShared = true): CmsAuditLogger
    {
        if ($getShared) {
            return static::getSharedInstance('cmsAuditLogger');
        }

        return new CmsAuditLogger(Database::connect());
    }

    public static function accountActivityLogger(
        bool $getShared = true,
    ): AccountActivityLogger {
        if ($getShared) {
            return static::getSharedInstance('accountActivityLogger');
        }

        return new AccountActivityLogger(
            static::cmsAuditLogger(),
            config(Authentication::class)->realmId,
        );
    }

    public static function accountActivityRepository(
        bool $getShared = true,
    ): AccountActivityRepository {
        if ($getShared) {
            return static::getSharedInstance('accountActivityRepository');
        }

        return new AccountActivityRepository(
            Database::connect(),
            config(Authentication::class)->realmId,
        );
    }

    public static function adminPinRepository(
        bool $getShared = true,
    ): AdminPinRepository {
        if ($getShared) {
            return static::getSharedInstance('adminPinRepository');
        }

        return new AdminPinRepository(Database::connect());
    }

    public static function adminAccessSession(
        bool $getShared = true,
    ): AdminAccessSession {
        if ($getShared) {
            return static::getSharedInstance('adminAccessSession');
        }

        $configuration = config(AdminSecurity::class);

        return new AdminAccessSession(
            static::session(),
            $configuration->idleTimeoutSeconds,
            $configuration->absoluteTimeoutSeconds,
        );
    }

    public static function adminPinService(
        bool $getShared = true,
    ): AdminPinService {
        if ($getShared) {
            return static::getSharedInstance('adminPinService');
        }

        return new AdminPinService(
            static::adminPinRepository(),
            new AdminPinHasher(config(Encryption::class)->key),
            static::adminAccessSession(),
            static::accountSessionGuard(),
        );
    }

    public static function adminPinRateLimiter(
        bool $getShared = true,
    ): AdminPinRateLimiter {
        if ($getShared) {
            return static::getSharedInstance('adminPinRateLimiter');
        }

        $configuration = config(AdminSecurity::class);

        return new AdminPinRateLimiter(
            Database::connect(),
            config(Encryption::class)->key,
            $configuration->maximumAttempts,
            $configuration->lockSeconds,
        );
    }

    /** Native template-based mail dispatcher; it contains no module-specific wiring. */
    public static function emailTemplateRepository(
        bool $getShared = true,
    ): EmailTemplateRepository {
        if ($getShared) {
            return static::getSharedInstance('emailTemplateRepository');
        }

        return new EmailTemplateRepository(Database::connect());
    }

    /** Native template-based mail dispatcher; it contains no module-specific wiring. */
    public static function fusionMailDispatcher(bool $getShared = true): FusionMailDispatcher
    {
        if ($getShared) {
            return static::getSharedInstance('fusionMailDispatcher');
        }

        $database = Database::connect();

        return new FusionMailDispatcher(
            static::email(['protocol' => 'mail'], false),
            static::emailTemplateRepository(),
            new EmailTemplateRenderer(
                static::smartyRenderer(),
                APPPATH . 'Views' . DIRECTORY_SEPARATOR . 'email_templates',
            ),
            new EmailLogRepository($database),
            config(Site::class),
            config(MailSettings::class),
        );
    }

    public static function mailQueuePayloadCipher(
        bool $getShared = true,
    ): MailQueuePayloadCipher {
        if ($getShared) {
            return static::getSharedInstance('mailQueuePayloadCipher');
        }

        return new MailQueuePayloadCipher(static::encrypter());
    }

    public static function mailQueueRepository(
        bool $getShared = true,
    ): MailQueueRepository {
        if ($getShared) {
            return static::getSharedInstance('mailQueueRepository');
        }

        return new MailQueueRepository(
            Database::connect(),
            static::cache(),
            static::mailQueuePayloadCipher(),
        );
    }

    public static function mailQueueProcessor(
        bool $getShared = true,
    ): MailQueueProcessor {
        if ($getShared) {
            return static::getSharedInstance('mailQueueProcessor');
        }

        return new MailQueueProcessor(
            static::mailQueueRepository(),
            static::mailQueuePayloadCipher(),
            static::fusionMailDispatcher(),
            static::emailTemplateRepository(),
            new RecoveryAccountRepository(
                Database::connect('account'),
                static::realmRegistry(),
                config(Authentication::class),
            ),
            new PasswordRecoveryRepository(Database::connect()),
        );
    }

    public static function mailQueueScheduler(
        bool $getShared = true,
    ): MailQueueScheduler {
        if ($getShared) {
            return static::getSharedInstance('mailQueueScheduler');
        }

        return new MailQueueScheduler(
            static::mailQueueRepository(),
            static::mailQueueProcessor(),
            WRITEPATH . 'locks' . DIRECTORY_SEPARATOR . 'mail-queue.lock',
        );
    }

    public static function queuedMailDispatcher(
        bool $getShared = true,
    ): QueuedMailDispatcher {
        if ($getShared) {
            return static::getSharedInstance('queuedMailDispatcher');
        }

        return new QueuedMailDispatcher(
            static::mailQueueRepository(),
            static::mailQueueScheduler(),
            config(Site::class)->hasSmtp
                && config(MailSettings::class)->sender !== '',
        );
    }

    /** Core registry for module-local service providers; module services stay out of this file. */
    public static function moduleServiceRegistry(
        bool $getShared = true,
    ): ModuleServiceRegistry {
        if ($getShared) {
            return static::getSharedInstance('moduleServiceRegistry');
        }

        return new ModuleServiceRegistry(
            static::moduleRuntimeRegistry(),
            static::moduleAutoloader(),
        );
    }

    public static function clientLanguage(
        bool $getShared = true,
    ): ClientLanguageRegistry {
        if ($getShared) {
            return static::getSharedInstance('clientLanguage');
        }

        return new ClientLanguageRegistry();
    }

    public static function installationState(
        bool $getShared = true,
    ): InstallationState {
        if ($getShared) {
            return static::getSharedInstance('installationState');
        }

        return new InstallationState(
            WRITEPATH . 'install' . DIRECTORY_SEPARATOR . 'installed.lock',
        );
    }

    public static function updateMaintenanceMode(
        bool $getShared = true,
    ): UpdateMaintenanceMode {
        if ($getShared) {
            return static::getSharedInstance('updateMaintenanceMode');
        }

        return new UpdateMaintenanceMode(
            WRITEPATH . 'update' . DIRECTORY_SEPARATOR . 'maintenance.lock',
        );
    }

    public static function installerPreflight(
        bool $getShared = true,
    ): InstallerPreflight {
        if ($getShared) {
            return static::getSharedInstance('installerPreflight');
        }

        return new InstallerPreflight();
    }

    public static function installerConnectionTester(
        bool $getShared = true,
    ): DatabaseConnectionTester {
        if ($getShared) {
            return static::getSharedInstance('installerConnectionTester');
        }

        return new DatabaseConnectionTester();
    }

    public static function installerConnectionConfigurationWriter(
        bool $getShared = true,
    ): ConnectionConfigurationWriter {
        if ($getShared) {
            return static::getSharedInstance(
                'installerConnectionConfigurationWriter',
            );
        }

        return new ConnectionConfigurationWriter(
            APPPATH . 'Config' . DIRECTORY_SEPARATOR . 'connections.php',
        );
    }

    public static function installerAuthenticationSchemaDetector(
        bool $getShared = true,
    ): AuthenticationSchemaDetector {
        if ($getShared) {
            return static::getSharedInstance(
                'installerAuthenticationSchemaDetector',
            );
        }

        return new AuthenticationSchemaDetector(Database::connect('account'));
    }

    public static function installerRealmRepository(
        bool $getShared = true,
    ): InstallerRealmRepository {
        if ($getShared) {
            return static::getSharedInstance('installerRealmRepository');
        }

        return new InstallerRealmRepository(
            Database::connect(),
            static::realmCredentialCipher(),
        );
    }

    public static function installerSchemaInstaller(
        bool $getShared = true,
    ): CmsSchemaInstaller {
        if ($getShared) {
            return static::getSharedInstance('installerSchemaInstaller');
        }

        return new CmsSchemaInstaller(
            Database::connect(),
            new SqlStatementReader(),
            new NativeMigrationInstaller(service('migrations')),
            static::installerSchemaVerifier(),
            ROOTPATH .
                'install' .
                DIRECTORY_SEPARATOR .
                'SQL' .
                DIRECTORY_SEPARATOR .
                'database.sql',
        );
    }

    public static function installerSchemaVerifier(
        bool $getShared = true,
    ): CmsSchemaVerifier {
        if ($getShared) {
            return static::getSharedInstance('installerSchemaVerifier');
        }

        return new CmsSchemaVerifier(Database::connect());
    }

    public static function installerOwnerBootstrapper(
        bool $getShared = true,
    ): OwnerBootstrapper {
        if ($getShared) {
            return static::getSharedInstance('installerOwnerBootstrapper');
        }

        return new OwnerBootstrapper(
            Database::connect(),
            Database::connect('account'),
            static::realmRegistry(),
        );
    }

    public static function installerOwnerConfigurationWriter(
        bool $getShared = true,
    ): OwnerConfigurationWriter {
        if ($getShared) {
            return static::getSharedInstance(
                'installerOwnerConfigurationWriter',
            );
        }

        return new OwnerConfigurationWriter(
            APPPATH . 'Config' . DIRECTORY_SEPARATOR . 'owner-config.php',
        );
    }

    public static function installerFusionConfigurationWriter(
        bool $getShared = true,
    ): FusionConfigurationWriter {
        if ($getShared) {
            return static::getSharedInstance(
                'installerFusionConfigurationWriter',
            );
        }

        return new FusionConfigurationWriter(
            APPPATH . 'Config' . DIRECTORY_SEPARATOR . 'fusion.php',
            APPPATH . 'Config' . DIRECTORY_SEPARATOR . 'fusion.php.dist',
        );
    }

    public static function installerOwnerPermissionBootstrapper(
        bool $getShared = true,
    ): OwnerPermissionBootstrapper {
        if ($getShared) {
            return static::getSharedInstance(
                'installerOwnerPermissionBootstrapper',
            );
        }

        return new OwnerPermissionBootstrapper(
            Database::connect(),
            static::moduleDiscovery(),
        );
    }

    public static function installationFinalizer(
        bool $getShared = true,
    ): InstallationFinalizer {
        if ($getShared) {
            return static::getSharedInstance('installationFinalizer');
        }

        return new InstallationFinalizer(
            static::installationState(),
            static::moduleDiscovery(),
            static::moduleManager(),
            static::themeManager(),
            static::installerOwnerPermissionBootstrapper(),
            static::installerSchemaVerifier(),
        );
    }

    public static function identity(bool $getShared = true): IdentityService
    {
        if ($getShared) {
            return static::getSharedInstance('identity');
        }

        return new IdentityService(
            new Ci4IdentitySession(service('session')),
            static fn (): AccountSessionGuard => static::accountSessionGuard(),
        );
    }

    public static function permissionDefinitions(
        bool $getShared = true,
    ): PermissionDefinitionReader {
        if ($getShared) {
            return static::getSharedInstance('permissionDefinitions');
        }

        return new ManifestPermissionDefinitionRepository(
            static::moduleRuntimeRegistry(),
        );
    }

    public static function permissionGrants(
        bool $getShared = true,
    ): PermissionGrantReader {
        if ($getShared) {
            return static::getSharedInstance('permissionGrants');
        }

        $configuration = static::fusionGenConfiguration();

        return new PermissionGrantRepository(
            Database::connect(),
            $configuration->guestGroupId,
            $configuration->playerGroupId,
        );
    }

    public static function authorization(
        bool $getShared = true,
    ): AuthorizationService {
        if ($getShared) {
            return static::getSharedInstance('authorization');
        }

        return new AuthorizationService(
            static::identity(),
            static::permissionDefinitions(),
            static::permissionGrants(),
            config(Owner::class)->accountId,
        );
    }

    public static function credentialVerifier(
        bool $getShared = true,
    ): CredentialVerifier {
        if ($getShared) {
            return static::getSharedInstance('credentialVerifier');
        }

        $realm = static::realmRegistry()->authenticationRealm(
            config(Authentication::class)->realmId,
        );
        if ($realm === null) {
            return new UnavailableCredentialVerifier();
        }

        try {
            $emulator = EmulatorRegistry::for($realm->emulator);

            return new EmulatorAccountCredentials(
                Database::connect('account'),
                new CmsAccountProfileRepository(Database::connect()),
                $emulator,
                static::accountSessionGuard(),
            );
        } catch (\InvalidArgumentException) {
            return new UnavailableCredentialVerifier();
        }
    }

    public static function accountSessionGuard(
        bool $getShared = true,
    ): AccountSessionGuard {
        if ($getShared) {
            return static::getSharedInstance('accountSessionGuard');
        }

        return new AccountSessionGuard(
            new AccountSessionVersionRepository(Database::connect()),
            static function (): int {
                $realm = static::realmRegistry()->authenticationRealm(
                    config(Authentication::class)->realmId,
                );

                return $realm?->id ?? 0;
            },
        );
    }

    public static function accountDeviceSessions(
        bool $getShared = true,
    ): AccountDeviceSessionRegistry {
        if ($getShared) {
            return static::getSharedInstance('accountDeviceSessions');
        }

        return new AccountDeviceSessionRegistry(
            Database::connect(),
            static::cache(),
            static::session(),
            static::request(),
            config(Encryption::class)->key,
            config(Session::class)->expiration,
        );
    }

    public static function authenticationPasswordPolicy(
        bool $getShared = true,
    ): AuthenticationPasswordPolicy {
        if ($getShared) {
            return static::getSharedInstance('authenticationPasswordPolicy');
        }

        return new AuthenticationPasswordPolicy(
            static::realmRegistry(),
            config(Authentication::class)->realmId,
        );
    }

    public static function realmRegistry(bool $getShared = true): RealmRegistry
    {
        if ($getShared) {
            return static::getSharedInstance('realmRegistry');
        }

        return new RealmRegistry(
            Database::connect(),
            static::fusionDataCache(),
        );
    }

    public static function realmCredentialCipher(
        bool $getShared = true,
    ): RealmCredentialCipher {
        if ($getShared) {
            return static::getSharedInstance('realmCredentialCipher');
        }

        return new RealmCredentialCipher(static::encrypter());
    }

    public static function realmSchemaDiagnostic(
        bool $getShared = true,
    ): RealmSchemaDiagnostic {
        if ($getShared) {
            return static::getSharedInstance('realmSchemaDiagnostic');
        }

        return new RealmSchemaDiagnostic();
    }

    public static function realmDatabaseEndpointGuard(
        bool $getShared = true,
    ): RealmDatabaseEndpointGuard {
        if ($getShared) {
            return static::getSharedInstance('realmDatabaseEndpointGuard');
        }

        return new RealmDatabaseEndpointGuard();
    }

    public static function realmConsoleTransport(
        bool $getShared = true,
    ): RealmConsoleTransport {
        if ($getShared) {
            return static::getSharedInstance('realmConsoleTransport');
        }

        return new RealmConsoleTransport();
    }

    public static function realmConsoleClient(
        bool $getShared = true,
    ): RealmConsoleClient {
        if ($getShared) {
            return static::getSharedInstance('realmConsoleClient');
        }

        return new RealmConsoleClient(
            Database::connect(),
            static::realmItemTemplateReader(),
            static::realmCredentialCipher(),
            static::realmConsoleTransport(),
        );
    }

    /** Opens per-realm character databases from the existing CMS realms table. */
    public static function realmCharacterDatabase(
        bool $getShared = true,
    ): RealmCharacterDatabase {
        if ($getShared) {
            return static::getSharedInstance('realmCharacterDatabase');
        }

        return new RealmCharacterDatabase(
            Database::connect(),
            static::realmCredentialCipher(),
            static::realmDatabaseEndpointGuard(),
            static::cache(),
        );
    }

    public static function realmCharacterProfileReader(
        bool $getShared = true,
    ): RealmCharacterProfileReader {
        if ($getShared) {
            return static::getSharedInstance('realmCharacterProfileReader');
        }

        return new RealmCharacterProfileReader(
            static::realmCharacterDatabase(),
        );
    }

    /** Opens per-realm World databases from the existing CMS realms table. */
    public static function realmWorldDatabase(
        bool $getShared = true,
    ): RealmWorldDatabase {
        if ($getShared) {
            return static::getSharedInstance('realmWorldDatabase');
        }

        return new RealmWorldDatabase(
            Database::connect(),
            static::realmCredentialCipher(),
            static::realmDatabaseEndpointGuard(),
            static::cache(),
        );
    }

    public static function realmItemTemplateReader(
        bool $getShared = true,
    ): RealmItemTemplateReader {
        if ($getShared) {
            return static::getSharedInstance('realmItemTemplateReader');
        }

        return new RealmItemTemplateReader(
            static::realmWorldDatabase(),
            static::fusionDataCache(),
            static::cmsItemTemplateRepository(),
            static::wowheadItemDataClient(),
        );
    }

    public static function realmOnlinePlayerReader(
        bool $getShared = true,
    ): RealmOnlinePlayerReader {
        if ($getShared) {
            return static::getSharedInstance('realmOnlinePlayerReader');
        }

        return new RealmOnlinePlayerReader(
            static::realmCharacterDatabase(),
            static::fusionDataCache(),
        );
    }

    public static function realmStatusReader(
        bool $getShared = true,
    ): RealmStatusReader {
        if ($getShared) {
            return static::getSharedInstance('realmStatusReader');
        }

        return new RealmStatusReader(Database::connect(), static::fusionDataCache());
    }

    public static function honorableKillReader(
        bool $getShared = true,
    ): HonorableKillReader {
        if ($getShared) {
            return static::getSharedInstance('honorableKillReader');
        }

        return new HonorableKillReader(
            static::realmCharacterDatabase(),
            static::fusionDataCache(),
        );
    }

    /** Resolves localized WoW catalogue values from app/Language. */
    public static function wowCatalog(bool $getShared = true): WowCatalog
    {
        if ($getShared) {
            return static::getSharedInstance('wowCatalog');
        }

        return new WowCatalog();
    }

    public static function spellTextReader(
        bool $getShared = true,
    ): SpellTextReader {
        if ($getShared) {
            return static::getSharedInstance('spellTextReader');
        }

        return new SpellTextReader(Database::connect(), static::fusionDataCache());
    }

    public static function itemIconResolver(
        bool $getShared = true,
    ): ItemIconResolver {
        if ($getShared) {
            return static::getSharedInstance('itemIconResolver');
        }

        return new ItemIconResolver(
            static::cmsItemTemplateRepository(),
            static::fusionDataCache(),
            static::wowheadItemDataClient(),
        );
    }

    public static function cmsItemTemplateRepository(
        bool $getShared = true,
    ): CmsItemTemplateRepository {
        if ($getShared) {
            return static::getSharedInstance('cmsItemTemplateRepository');
        }

        return new CmsItemTemplateRepository(Database::connect());
    }

    public static function wowheadItemDataClient(
        bool $getShared = true,
    ): WowheadItemDataClient
    {
        if ($getShared) {
            return static::getSharedInstance('wowheadItemDataClient');
        }

        return new WowheadItemDataClient(
            static::boundedCurlRequest(false),
            config(Site::class)->itemDataApi,
            static::cache(),
        );
    }

    public static function sideboxRenderer(
        bool $getShared = true,
    ): SideboxRenderer {
        if ($getShared) {
            return static::getSharedInstance('sideboxRenderer');
        }

        $config = static::fusionGenConfiguration();
        $database = Database::connect();

        return new SideboxRenderer(
            new SideboxRepository($database, static::fusionDataCache()),
            new SideboxAccessPolicy(
                $database,
                static::identity(),
                $config->guestGroupId,
                $config->playerGroupId,
                config(Owner::class)->accountId,
            ),
            static::moduleRuntimeRegistry(),
        );
    }

    public static function moduleAvailability(bool $getShared = true): \FusionGen\Modules\ModuleAvailability
    {
        if ($getShared) {
            return static::getSharedInstance('moduleAvailability');
        }

        return new \FusionGen\Modules\ModuleAvailability(
            static::moduleRuntimeRegistry(),
            static::authorization(),
        );
    }

    public static function themePageRenderer(
        bool $getShared = true,
    ): ThemePageRenderer {
        if ($getShared) {
            return static::getSharedInstance('themePageRenderer');
        }

        return new ThemePageRenderer(
            static::themeModuleViewResolver(),
            new CurrentModuleResolver(
                static::router(),
                ROOTPATH . 'modules',
            ),
            new ModulePageAssetResolver(
                static::assetUrlGenerator(),
                static::moduleManager(),
                ROOTPATH . 'modules',
            ),
            static::smartyRenderer(),
            static::sideboxRenderer(),
            static::assetUrlGenerator(),
            new ThemeNavigationRepository(
                Database::connect(),
                new ThemeNavigationAccessPolicy(
                    Database::connect(),
                    static::identity(),
                    static::fusionGenConfiguration()->guestGroupId,
                    static::fusionGenConfiguration()->playerGroupId,
                    config(Owner::class)->accountId,
                ),
                static::fusionDataCache(),
            ),
            new ThemeSliderRepository(
                Database::connect(),
                static::fusionDataCache(),
            ),
            static::themeAccountSummaryReader(),
            new ThemeVoteReminder(config(Site::class)),
            new ThemeAnalytics(config(Site::class)),
            config(Site::class),
            static::moduleAvailability(),
        );
    }

    public static function themeAccountSummaryReader(
        bool $getShared = true,
    ): ThemeAccountSummaryReader {
        if ($getShared) {
            return static::getSharedInstance('themeAccountSummaryReader');
        }

        return new ThemeAccountSummaryReader(
            Database::connect(),
            static::identity(),
            static::assetUrlGenerator(),
            static::moduleManager(),
        );
    }

    public static function loginAttemptStore(
        bool $getShared = true,
    ): LoginAttemptStore {
        if ($getShared) {
            return static::getSharedInstance('loginAttemptStore');
        }

        return new LoginAttemptRepository(Database::connect());
    }

    public static function loginRateLimiter(
        bool $getShared = true,
    ): LoginRateLimiter {
        if ($getShared) {
            return static::getSharedInstance('loginRateLimiter');
        }

        $config = static::fusionGenConfiguration();
        $site = config(Site::class);

        return new LoginRateLimiter(
            static::loginAttemptStore(),
            $config->loginRateLimitSecret,
            $site->blockAttempts,
            $site->blockDuration * 60,
        );
    }

    public static function assetRegistry(
        bool $getShared = true,
    ): AssetRegistryRepository {
        if ($getShared) {
            return static::getSharedInstance('assetRegistry');
        }

        return new AssetRegistryRepository(
            Database::connect(),
            static::cache(),
            config(Encryption::class)->key,
            static::packageMetadataValidationSeconds(),
            ROOTPATH,
        );
    }

    public static function assetSynchronizer(
        bool $getShared = true,
    ): AssetSynchronizer {
        if ($getShared) {
            return static::getSharedInstance('assetSynchronizer');
        }

        $config = static::fusionGenConfiguration();

        return new AssetSynchronizer(
            static::assetRegistry(),
            $config->publicAssetsPath,
            $config->assetLockPath,
        );
    }

    public static function assetUrlGenerator(
        bool $getShared = true,
    ): AssetUrlGenerator {
        if ($getShared) {
            return static::getSharedInstance('assetUrlGenerator');
        }

        $site = config(Site::class);

        return new AssetUrlGenerator(
            static::assetRegistry(),
            $site->cdnEnabled ? $site->cdnUrl : config(App::class)->baseURL,
            static::fusionGenConfiguration()->publicAssetsPath,
            ROOTPATH . 'modules',
            ROOTPATH . 'themes',
            static::assetMinifier(),
        );
    }

    public static function assetMinifier(bool $getShared = true): AssetMinifier
    {
        if ($getShared) {
            return static::getSharedInstance('assetMinifier');
        }
        $site = config(Site::class);
        $base = config(App::class)->baseURL;

        return new AssetMinifier(
            dirname(static::fusionGenConfiguration()->publicAssetsPath),
            $base,
            $site->cdnEnabled ? $site->cdnUrl : $base,
            $site->minifyCss,
            $site->minifyJs,
        );
    }

    public static function smartyRenderer(
        bool $getShared = true,
    ): SmartyRenderer {
        if ($getShared) {
            return static::getSharedInstance('smartyRenderer');
        }

        return new SmartyRenderer(
            static::fusionGenConfiguration()->smartyCompilePath,
            static::themeModuleViewResolver(),
            static::assetMinifier(),
        );
    }

    public static function themeModuleViewResolver(
        bool $getShared = true,
    ): ThemeModuleViewResolver {
        if ($getShared) {
            return static::getSharedInstance('themeModuleViewResolver');
        }

        return new ThemeModuleViewResolver(
            ROOTPATH . 'modules',
            static fn (): ?array => static::themeManager()->active(ThemeArea::Frontend),
        );
    }

    public static function packageInstallationRepository(
        bool $getShared = true,
    ): PackageInstallationRepository {
        if ($getShared) {
            return static::getSharedInstance('packageInstallationRepository');
        }

        return new PackageInstallationRepository(
            Database::connect(),
            static::cache(),
            config(Encryption::class)->key,
            static::packageMetadataValidationSeconds(),
        );
    }

    public static function manifestValidator(
        bool $getShared = true,
    ): ManifestValidator {
        if ($getShared) {
            return static::getSharedInstance('manifestValidator');
        }

        return new Ci4ManifestValidator(service('validation'));
    }

    public static function packageDiscoveryCache(
        bool $getShared = true,
    ): PackageDiscoveryCache {
        if ($getShared) {
            return static::getSharedInstance('packageDiscoveryCache');
        }

        return new PackageDiscoveryCache(
            static::cache(),
            config(Encryption::class)->key,
            static::packageMetadataValidationSeconds(),
        );
    }

    public static function moduleDiscovery(
        bool $getShared = true,
    ): ModuleDiscovery {
        if ($getShared) {
            return static::getSharedInstance('moduleDiscovery');
        }

        return new ModuleDiscovery(
            ROOTPATH . 'modules',
            static::manifestValidator(),
            static::packageDiscoveryCache(),
        );
    }

    public static function moduleManager(bool $getShared = true): ModuleManager
    {
        if ($getShared) {
            return static::getSharedInstance('moduleManager');
        }

        return new ModuleManager(
            static::moduleDiscovery(),
            static::packageInstallationRepository(),
            static::assetSynchronizer(),
            static::moduleMigrationManager(),
            WRITEPATH . 'locks' . DIRECTORY_SEPARATOR . 'module-lifecycle.lock',
            static::platformRequirementChecker(),
        );
    }

    public static function moduleMigrationManager(
        bool $getShared = true,
    ): ModuleMigrationManager {
        if ($getShared) {
            return static::getSharedInstance('moduleMigrationManager');
        }

        return new ModuleMigrationManager(
            static::migrations(null, null, false),
            static::moduleAutoloader(),
        );
    }

    public static function moduleArchiveInstaller(
        bool $getShared = true,
    ): ModuleArchiveInstaller {
        if ($getShared) {
            return static::getSharedInstance('moduleArchiveInstaller');
        }

        return new ModuleArchiveInstaller(
            ROOTPATH . 'modules',
            static::manifestValidator(),
            static::platformRequirementChecker(),
        );
    }

    public static function platformRequirementChecker(
        bool $getShared = true,
    ): PlatformRequirementChecker {
        if ($getShared) {
            return static::getSharedInstance('platformRequirementChecker');
        }

        return PlatformRequirementChecker::current(ROOTPATH . 'fusiongen.json');
    }

    public static function moduleConfiguration(
        bool $getShared = true,
    ): ModuleConfigurationManager {
        if ($getShared) {
            return static::getSharedInstance('moduleConfiguration');
        }

        return new ModuleConfigurationManager(
            static::moduleDiscovery(),
            static::moduleAutoloader(),
        );
    }

    public static function moduleAutoloader(
        bool $getShared = true,
    ): ModuleAutoloader {
        if ($getShared) {
            return static::getSharedInstance('moduleAutoloader');
        }

        return new ModuleAutoloader(
            static::moduleRuntimeRegistry(),
            service('autoloader'),
        );
    }

    public static function moduleRuntimeRegistry(
        bool $getShared = true,
    ): ModuleRuntimeRegistry {
        if ($getShared) {
            return static::getSharedInstance('moduleRuntimeRegistry');
        }

        return new ModuleRuntimeRegistry(
            static::moduleDiscovery(),
            static::packageInstallationRepository(),
        );
    }

    public static function moduleRouteRegistrar(
        bool $getShared = true,
    ): ModuleRouteRegistrar {
        if ($getShared) {
            return static::getSharedInstance('moduleRouteRegistrar');
        }

        return new ModuleRouteRegistrar(
            static::moduleRuntimeRegistry(),
            static::cache(),
            service('locator'),
            config(Modules::class),
            config(Routing::class),
            config(Encryption::class)->key,
            implode('|', [
                ENVIRONMENT,
                (string) service('request')->getServer('HTTP_HOST'),
                service('request')->getLocale(),
            ]),
            trim(service('request')->getUri()->getPath(), '/'),
        );
    }

    public static function themeDiscovery(
        bool $getShared = true,
    ): ThemeDiscovery {
        if ($getShared) {
            return static::getSharedInstance('themeDiscovery');
        }

        return new ThemeDiscovery(
            ROOTPATH . 'themes',
            static::manifestValidator(),
            static::packageDiscoveryCache(),
        );
    }

    public static function themeLanguageAutoloader(
        bool $getShared = true,
    ): ThemeLanguageAutoloader {
        if ($getShared) {
            return static::getSharedInstance('themeLanguageAutoloader');
        }

        return new ThemeLanguageAutoloader(
            static::themeDiscovery(),
            static::packageInstallationRepository(),
            service('autoloader'),
        );
    }

    public static function themeManager(bool $getShared = true): ThemeManager
    {
        if ($getShared) {
            return static::getSharedInstance('themeManager');
        }

        return new ThemeManager(
            static::themeDiscovery(),
            static::packageInstallationRepository(),
            static::assetSynchronizer(),
            config(Site::class)->frontendTheme,
            config(Site::class)->adminTheme,
        );
    }
}
