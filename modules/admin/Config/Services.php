<?php

declare(strict_types=1);

namespace Modules\Admin\Config;

use Config\Database;
use Config\Encryption;
use Config\Services as AppServices;
use Config\Site;
use FusionGen\Installation\SqlStatementReader;
use FusionGen\Modules\CurrentModuleResolver;
use FusionGen\Themes\ModulePageAssetResolver;
use FusionGen\Updates\GitHubReleaseChecker;
use FusionGen\Updates\InstalledRelease;
use FusionGen\Updates\ReleaseFileTransaction;
use FusionGen\Updates\ReleasePackageStager;
use FusionGen\Updates\ReleaseSignatureVerifier;
use FusionGen\Updates\SecureReleaseDownloader;
use FusionGen\Updates\UpdateCheckStore;
use FusionGen\Updates\UpdateFilesystemPreflight;
use FusionGen\Updates\UpdateInstaller;
use FusionGen\Updates\UpdateMigrationRunner;
use FusionGen\Updates\UpdatePathPolicy;
use Modules\Admin\Infrastructure\VisitorStatisticsRepository;
use Modules\Admin\Services\AdminAccessPageRenderer;
use Modules\Admin\Services\AdminNavigationBuilder;
use Modules\Admin\Services\AdminPageAssetCollector;
use Modules\Admin\Services\AdminPageRenderer;
use Modules\Admin\Services\AdminShellContextBuilder;
use Modules\Admin\Services\AutomaticBackupScheduler;
use Modules\Admin\Services\AutomaticUpdateCheckScheduler;
use Modules\Admin\Services\CmsBackupManager;
use Modules\Admin\Services\DailyVisitorTracker;
use Modules\Admin\Services\RuntimeInformation;

final class Services
{
    private static ?AdminAccessPageRenderer $accessPageRenderer = null;
    private static ?AdminPageRenderer $pageRenderer = null;
    private static ?AutomaticBackupScheduler $automaticBackupScheduler = null;
    private static ?AutomaticUpdateCheckScheduler $automaticUpdateCheckScheduler = null;
    private static ?CmsBackupManager $backupManager = null;
    private static ?\Modules\Admin\Services\DatabaseBackupService $databaseBackups = null;
    private static ?\Modules\Admin\Services\DatabaseBackupScheduler $databaseBackupScheduler = null;
    private static ?DailyVisitorTracker $dailyVisitorTracker = null;
    private static ?GitHubReleaseChecker $releaseChecker = null;
    private static ?InstalledRelease $installedRelease = null;
    private static ?RuntimeInformation $runtimeInformation = null;
    private static ?UpdateInstaller $updateInstaller = null;
    private static ?UpdateFilesystemPreflight $updatePreflight = null;
    private static ?VisitorStatisticsRepository $visitorStatistics = null;

    public static function runtimeInformation(bool $getShared = true): RuntimeInformation
    {
        if ($getShared && self::$runtimeInformation !== null) {
            return self::$runtimeInformation;
        }

        $information = new RuntimeInformation();
        if ($getShared) {
            self::$runtimeInformation = $information;
        }

        return $information;
    }

    public static function dailyVisitorTracker(bool $getShared = true): DailyVisitorTracker
    {
        if ($getShared && self::$dailyVisitorTracker !== null) {
            return self::$dailyVisitorTracker;
        }

        $tracker = new DailyVisitorTracker(
            self::visitorStatistics(),
            config(Encryption::class)->key,
        );
        if ($getShared) {
            self::$dailyVisitorTracker = $tracker;
        }

        return $tracker;
    }

    public static function visitorStatistics(bool $getShared = true): VisitorStatisticsRepository
    {
        if ($getShared && self::$visitorStatistics !== null) {
            return self::$visitorStatistics;
        }

        $repository = new VisitorStatisticsRepository(
            Database::connect(),
            service('fusionDataCache'),
        );
        if ($getShared) {
            self::$visitorStatistics = $repository;
        }

        return $repository;
    }

    public static function automaticBackupScheduler(
        bool $getShared = true,
    ): AutomaticBackupScheduler {
        if ($getShared && self::$automaticBackupScheduler !== null) {
            return self::$automaticBackupScheduler;
        }

        $configuration = self::backupConfiguration();
        $scheduler = new AutomaticBackupScheduler(
            self::backupManager(),
            service('cache'),
            WRITEPATH . 'locks' . DIRECTORY_SEPARATOR . 'automatic-backup.lock',
            $configuration['automatic'],
            $configuration['interval_hours'] * 3600,
        );
        if ($getShared) {
            self::$automaticBackupScheduler = $scheduler;
        }

        return $scheduler;
    }

    public static function automaticUpdateCheckScheduler(
        bool $getShared = true,
    ): AutomaticUpdateCheckScheduler {
        if ($getShared && self::$automaticUpdateCheckScheduler !== null) {
            return self::$automaticUpdateCheckScheduler;
        }

        $configuration = self::updateConfiguration();
        $scheduler = new AutomaticUpdateCheckScheduler(
            self::releaseChecker(),
            $configuration['automatic_checks'],
        );
        if ($getShared) {
            self::$automaticUpdateCheckScheduler = $scheduler;
        }

        return $scheduler;
    }

    public static function installedRelease(bool $getShared = true): InstalledRelease
    {
        if ($getShared && self::$installedRelease !== null) {
            return self::$installedRelease;
        }

        $release = InstalledRelease::fromFile(ROOTPATH . 'fusiongen.json');
        if ($getShared) {
            self::$installedRelease = $release;
        }

        return $release;
    }

    public static function releaseChecker(bool $getShared = true): GitHubReleaseChecker
    {
        if ($getShared && self::$releaseChecker !== null) {
            return self::$releaseChecker;
        }

        $configuration = self::updateConfiguration();
        $checker = new GitHubReleaseChecker(
            AppServices::boundedCurlRequest(false),
            self::installedRelease(),
            new UpdateCheckStore(
                WRITEPATH . 'update' . DIRECTORY_SEPARATOR . 'check.json',
                WRITEPATH,
            ),
            WRITEPATH . 'locks' . DIRECTORY_SEPARATOR . 'update-check.lock',
            $configuration['check_interval_hours'] * 3600,
        );
        if ($getShared) {
            self::$releaseChecker = $checker;
        }

        return $checker;
    }

    public static function updatePreflight(
        bool $getShared = true,
    ): UpdateFilesystemPreflight {
        if ($getShared && self::$updatePreflight !== null) {
            return self::$updatePreflight;
        }

        $preflight = new UpdateFilesystemPreflight(
            ROOTPATH,
            ['app', 'install', 'modules', 'public', 'themes', 'vendor'],
            [
                '.env.example',
                '.htaccess',
                'composer.json',
                'composer.lock',
                'fusiongen.json',
                'LICENSE',
                'spark',
            ],
            service('cache'),
            300,
        );
        if ($getShared) {
            self::$updatePreflight = $preflight;
        }

        return $preflight;
    }

    public static function updateInstaller(bool $getShared = true): UpdateInstaller
    {
        if ($getShared && self::$updateInstaller !== null) {
            return self::$updateInstaller;
        }

        $release = self::installedRelease();
        $paths = self::updatePathPolicy();
        $installer = new UpdateInstaller(
            self::releaseChecker(),
            $release,
            self::updatePreflight(),
            new ReleaseSignatureVerifier(
                APPPATH
                    . 'FusionGen'
                    . DIRECTORY_SEPARATOR
                    . 'Updates'
                    . DIRECTORY_SEPARATOR
                    . 'Trust'
                    . DIRECTORY_SEPARATOR
                    . 'release-public.pem',
            ),
            new SecureReleaseDownloader(
                $release->repository,
                'FusionGEN/' . $release->version,
            ),
            new ReleasePackageStager(
                WRITEPATH . 'update' . DIRECTORY_SEPARATOR . 'staging',
                $paths,
            ),
            new ReleaseFileTransaction(
                WRITEPATH . 'update' . DIRECTORY_SEPARATOR . 'transactions',
                $paths,
            ),
            service('updateMaintenanceMode'),
            new UpdateMigrationRunner(service('migrations')),
            AppServices::moduleDiscovery(),
            AppServices::moduleManager(),
            self::backupManager(),
            WRITEPATH . 'update' . DIRECTORY_SEPARATOR . 'downloads',
            WRITEPATH . 'locks' . DIRECTORY_SEPARATOR . 'update-install.lock',
        );
        if ($getShared) {
            self::$updateInstaller = $installer;
        }

        return $installer;
    }

    private static function updatePathPolicy(): UpdatePathPolicy
    {
        return new UpdatePathPolicy(
            ROOTPATH,
            ['app', 'install', 'modules', 'public', 'themes', 'vendor'],
            [
                '.env.example',
                '.htaccess',
                'composer.json',
                'composer.lock',
                'fusiongen.json',
                'LICENSE',
                'spark',
            ],
        );
    }

    public static function databaseBackupScheduler(bool $getShared = true): \Modules\Admin\Services\DatabaseBackupScheduler
    {
        if ($getShared && self::$databaseBackupScheduler !== null) return self::$databaseBackupScheduler;
        $scheduler = new \Modules\Admin\Services\DatabaseBackupScheduler(
            new \Modules\Admin\Services\DatabaseBackupStore(WRITEPATH . 'database-backups', WRITEPATH),
            static fn () => self::databaseBackups(), config(Encryption::class)->key);
        if ($getShared) self::$databaseBackupScheduler = $scheduler;
        return $scheduler;
    }

    public static function databaseBackups(bool $getShared = true): \Modules\Admin\Services\DatabaseBackupService
    {
        if ($getShared && self::$databaseBackups !== null) return self::$databaseBackups;
        $config = config(Database::class);
        $settings = require __DIR__ . '/Backups.php';
        $catalog = new \Modules\Admin\Services\DatabaseBackupCatalog(
            $config->{$config->defaultGroup}, $config->account,
            Database::connect()->table('realms')->select('id, realmName, hostname, username, password, char_database, world_database, override_hostname_char, override_username_char, override_password_char, override_port_char, override_hostname_world, override_username_world, override_password_world, override_port_world')->get()->getResultArray(),
            static fn (string $value, int $id, string $field): string => service('realmCredentialCipher')->decrypt($value, $id, $field),
        );
        $store = new \Modules\Admin\Services\DatabaseBackupStore(WRITEPATH . 'database-backups', WRITEPATH);
        $binary = $settings['dump_binary'] ?? '';
        if ($binary === '') $binary = \Modules\Admin\Services\DatabaseBackupDumper::detectBinary(PHP_BINARY);
        $dumper = new \Modules\Admin\Services\DatabaseBackupDumper($binary, (int) ($settings['dump_timeout_seconds'] ?? 3600));
        $manager = new \Modules\Admin\Services\DatabaseBackupService($catalog, $store,
            new \Modules\Admin\Services\DatabaseBackupPolicies($store, $settings),
            $dumper->dump(...), config(Encryption::class)->key);
        if ($getShared) self::$databaseBackups = $manager;
        return $manager;
    }

    public static function backupManager(bool $getShared = true): CmsBackupManager
    {
        if ($getShared && self::$backupManager !== null) {
            return self::$backupManager;
        }

        $configuration = self::backupConfiguration();
        $manager = new CmsBackupManager(
            Database::connect(),
            new SqlStatementReader(),
            WRITEPATH . 'backups',
            config(Encryption::class)->key,
            $configuration['max_keep'],
        );
        if ($getShared) {
            self::$backupManager = $manager;
        }

        return $manager;
    }

    public static function pageRenderer(bool $getShared = true): AdminPageRenderer
    {
        if ($getShared && self::$pageRenderer !== null) {
            return self::$pageRenderer;
        }

        $renderer = new AdminPageRenderer(
            service('smartyRenderer'),
            new CurrentModuleResolver(service('router'), ROOTPATH . 'modules'),
            new AdminPageAssetCollector(
                new ModulePageAssetResolver(
                    service('assetUrlGenerator'),
                    service('moduleManager'),
                    ROOTPATH . 'modules',
                ),
                service('themeManager'),
                service('assetUrlGenerator'),
            ),
            new AdminShellContextBuilder(
                new AdminNavigationBuilder(
                    service('moduleRuntimeRegistry'),
                    service('authorization'),
                    service('router'),
                ),
                service('identity'),
                config(Site::class),
            ),
        );
        if ($getShared) {
            self::$pageRenderer = $renderer;
        }

        return $renderer;
    }

    public static function accessPageRenderer(
        bool $getShared = true,
    ): AdminAccessPageRenderer {
        if ($getShared && self::$accessPageRenderer !== null) {
            return self::$accessPageRenderer;
        }

        $renderer = new AdminAccessPageRenderer(
            service('smartyRenderer'),
            service('themeManager'),
            service('assetUrlGenerator'),
            config(Site::class),
        );
        if ($getShared) {
            self::$accessPageRenderer = $renderer;
        }

        return $renderer;
    }

    /** @return array{automatic: bool, interval_hours: int, max_keep: int} */
    private static function backupConfiguration(): array
    {
        $configuration = require __DIR__ . DIRECTORY_SEPARATOR . 'Backups.php';
        $configuration = is_array($configuration) ? $configuration : [];

        return [
            'automatic' => is_bool($configuration['automatic'] ?? null)
                ? $configuration['automatic']
                : true,
            'interval_hours' => self::boundedInteger(
                $configuration['interval_hours'] ?? null,
                12,
                1,
                8760,
            ),
            'max_keep' => self::boundedInteger(
                $configuration['max_keep'] ?? null,
                6,
                1,
                100,
            ),
        ];
    }

    /** @return array{automatic_checks: bool, check_interval_hours: int} */
    private static function updateConfiguration(): array
    {
        $configuration = require __DIR__ . DIRECTORY_SEPARATOR . 'Updates.php';
        $configuration = is_array($configuration) ? $configuration : [];

        return [
            'automatic_checks' => is_bool($configuration['automatic_checks'] ?? null)
                ? $configuration['automatic_checks']
                : true,
            'check_interval_hours' => self::boundedInteger(
                $configuration['check_interval_hours'] ?? null,
                12,
                1,
                168,
            ),
        ];
    }

    private static function boundedInteger(
        mixed $value,
        int $default,
        int $minimum,
        int $maximum,
    ): int {
        return is_int($value)
            ? max($minimum, min($maximum, $value))
            : $default;
    }
}
