<?php

declare(strict_types=1);

require __DIR__ . '/Support/render_bootstrap.php';

use FusionGen\Rendering\SmartyRenderer;
use FusionGen\Updates\InstalledRelease;
use FusionGen\Updates\GitHubReleaseChecker;
use FusionGen\Updates\ReleaseFileTransaction;
use FusionGen\Updates\ReleaseManifest;
use FusionGen\Updates\ReleaseSignatureVerifier;
use FusionGen\Updates\UpdateCheckStore;
use FusionGen\Updates\UpdateFilesystemPreflight;
use FusionGen\Updates\UpdateMaintenanceMode;
use FusionGen\Updates\UpdatePathPolicy;

require dirname(__DIR__) . '/vendor/autoload.php';

$root = dirname(__DIR__);
$release = InstalledRelease::fromFile($root . '/fusiongen.json');
if (
    preg_match('/^\d+\.\d+\.\d+$/D', $release->version) !== 1
    || $release->channel !== 'stable'
    || $release->repository !== 'FusionGen/FusionGEN'
    || $release->branch !== 'fgen_v3'
    || $release->releasesApiUrl()
        !== 'https://api.github.com/repos/FusionGen/FusionGEN/releases?per_page=100'
) {
    throw new RuntimeException('Installed FusionGEN release metadata is invalid.');
}

// Published releases are repository-wide, not branch-specific. Never let a
// release from another development line become an install candidate.
$checkerReflection = new ReflectionClass(GitHubReleaseChecker::class);
$scopedChecker = $checkerReflection->newInstanceWithoutConstructor();
$checkerReflection->getProperty('installed')->setValue($scopedChecker, $release);
$parseRelease = $checkerReflection->getMethod('release');
$candidate = [
    'draft' => false,
    'prerelease' => false,
    'target_commitish' => 'fgen_v3',
    'tag_name' => 'v3.0.1',
    'html_url' => 'https://github.com/FusionGen/FusionGEN/releases/tag/v3.0.1',
    'published_at' => '2026-12-01T10:00:00Z',
    'assets' => array_map(static fn (string $suffix): array => [
        'name' => 'fusiongen-3.0.1.' . $suffix,
        'browser_download_url' => 'https://github.com/FusionGen/FusionGEN/releases/download/v3.0.1/fusiongen-3.0.1.' . $suffix,
        'digest' => 'sha256:' . str_repeat('a', 64),
        'size' => 100,
        'state' => 'uploaded',
    ], ['zip', 'manifest.json', 'sig']),
];
if ($parseRelease->invoke($scopedChecker, $candidate) === null) {
    throw new RuntimeException('The configured upstream branch release was rejected.');
}
foreach (['main', '', str_repeat('a', 40)] as $wrongBranch) {
    $wrongCandidate = $candidate;
    $wrongCandidate['target_commitish'] = $wrongBranch;
    if ($parseRelease->invoke($scopedChecker, $wrongCandidate) !== null) {
        throw new RuntimeException('A release without the configured branch target was accepted.');
    }
}
$unsignedCandidate = $candidate;
array_pop($unsignedCandidate['assets']);
if ($parseRelease->invoke($scopedChecker, $unsignedCandidate) !== null) {
    throw new RuntimeException('An unsigned release was accepted.');
}
if ($checkerReflection->getMethod('highestRelease')->invoke($scopedChecker, []) !== null) {
    throw new RuntimeException('An empty release list must not be reported as current.');
}
$projectTrustRoot = new ReleaseSignatureVerifier(
    $root . '/app/FusionGen/Updates/Trust/release-public.pem',
);
if (!$projectTrustRoot->isConfigured()) {
    throw new RuntimeException('The FusionGEN release trust root is unavailable or invalid.');
}

$checker = (string) file_get_contents(
    $root . '/app/FusionGen/Updates/GitHubReleaseChecker.php',
);
$installedReleaseSource = (string) file_get_contents(
    $root . '/app/FusionGen/Updates/InstalledRelease.php',
);
$storeSource = (string) file_get_contents(
    $root . '/app/FusionGen/Updates/UpdateCheckStore.php',
);
$preflightSource = (string) file_get_contents(
    $root . '/app/FusionGen/Updates/UpdateFilesystemPreflight.php',
);
$scheduler = (string) file_get_contents(
    $root . '/modules/admin/Services/AutomaticUpdateCheckScheduler.php',
);
$events = (string) file_get_contents($root . '/modules/admin/Config/Events.php');
$services = (string) file_get_contents($root . '/modules/admin/Config/Services.php');
$routes = (string) file_get_contents($root . '/modules/admin/Config/Routes.php');
$controller = (string) file_get_contents(
    $root . '/modules/admin/Controllers/UpdateAdminController.php',
);
$installerSource = (string) file_get_contents(
    $root . '/app/FusionGen/Updates/UpdateInstaller.php',
);
$stagerSource = (string) file_get_contents(
    $root . '/app/FusionGen/Updates/ReleasePackageStager.php',
);
$downloaderSource = (string) file_get_contents(
    $root . '/app/FusionGen/Updates/SecureReleaseDownloader.php',
);
$releaseBuilderSource = (string) file_get_contents(
    $root . '/tools/build_fusiongen_release.php',
);
$releaseWorkflow = (string) file_get_contents(
    $root . '/.github/workflows/release.yml',
);
$template = (string) file_get_contents(
    $root . '/modules/admin/Views/update_index.tpl',
);
$dashboardTemplate = (string) file_get_contents(
    $root . '/modules/admin/Views/operations_index.tpl',
);
$adminJavascript = (string) file_get_contents(
    $root . '/modules/admin/Assets/js/admin.js',
);
$manifest = json_decode(
    (string) file_get_contents($root . '/modules/admin/manifest.json'),
    true,
    32,
    JSON_THROW_ON_ERROR,
);

foreach ([
    "'connect_timeout' => 3",
    "'timeout' => 7",
    "'http_errors' => false",
    "'allow_redirects' => false",
    "'verify' => true",
    "'If-None-Match'",
    "getHeaderLine('ETag')",
    "\$previous['status'] = version_compare(",
    "'published_at'",
    "'state'] ?? null) !== 'uploaded'",
    'MAX_RESPONSE_BYTES',
    'sha256:',
    "'fusiongen-' . \$version . '.zip'",
    "'fusiongen-' . \$version . '.manifest.json'",
    "'fusiongen-' . \$version . '.sig'",
    'version_compare(',
    '($release[\'draft\'] ?? true) !== false',
    '($release[\'prerelease\'] ?? true) !== false',
    "isset(\$parts['port'])",
] as $expected) {
    if (!str_contains($checker, $expected)) {
        throw new RuntimeException('GitHub release checking is incomplete: ' . $expected);
    }
}
foreach ([
    'assertCleanTrackedWorktree',
    'assertVendorMatchesLock',
    "str_starts_with(\$relative, 'vendor/')",
    "':(exclude)vendor'",
    'The private signing key must remain outside the repository.',
    'assertTrustRootMatches',
    "'preserve' => \$policy->isProtected(\$relative)",
    'openssl_sign(',
] as $expected) {
    if (!str_contains($releaseBuilderSource, $expected)) {
        throw new RuntimeException('The signed release builder is incomplete: ' . $expected);
    }
}
foreach ([
    'FUSIONGEN_UPDATE_PRIVATE_KEY',
    'FUSIONGEN_UPDATE_KEY_PASSPHRASE',
    'php tools/run_contracts.php',
    'composer audit --locked --no-interaction',
    'composer check-platform-reqs --lock',
    'gh release create',
    '--target',
    "trap 'rm -f",
] as $expected) {
    if (!str_contains($releaseWorkflow, $expected)) {
        throw new RuntimeException('The signed GitHub release workflow is incomplete: ' . $expected);
    }
}
if (substr_count($releaseWorkflow, 'FUSIONGEN_UPDATE_KEY_PASSPHRASE:') !== 1) {
    throw new RuntimeException('The release passphrase must only be exposed to the signing step.');
}
if (substr_count($releaseWorkflow, 'GH_TOKEN:') !== 1) {
    throw new RuntimeException('The write-capable GitHub token must only be exposed to the publishing step.');
}
foreach (['api.github.com', 'github.com', 'allow_redirects'] as $required) {
    if (!str_contains($checker . $installedReleaseSource, $required)) {
        throw new RuntimeException('Update endpoint validation is incomplete: ' . $required);
    }
}
foreach (['atomic Windows/Linux replacement', 'tempnam(', 'rename(', 'is_link('] as $expected) {
    if (!str_contains($storeSource, $expected)) {
        throw new RuntimeException('Cross-platform update status storage is incomplete.');
    }
}
foreach (['PHP_OS_FAMILY', 'is_writable(', 'is_executable(', 'processUser', 'UpdatePathPolicy'] as $expected) {
    if (!str_contains($preflightSource, $expected)) {
        throw new RuntimeException('Cross-platform filesystem preflight is incomplete: ' . $expected);
    }
}
foreach (['fastcgi_finish_request', 'litespeed_finish_request', 'session_write_close'] as $expected) {
    if (!str_contains($scheduler, $expected)) {
        throw new RuntimeException('After-response update checking is incomplete: ' . $expected);
    }
}
if (
    !str_contains($events, '$updateScheduled')
    || !str_contains($events, "module_service('admin', 'databaseBackupScheduler')")
    || !str_contains($services, 'AppServices::boundedCurlRequest(false)')
) {
    throw new RuntimeException('Update checks and backups are not safely sequenced.');
}
foreach ([
    "'admin/updates'",
    "'admin/updates/check'",
    "'admin/updates/dashboard'",
    'permission:admin.manage_updates',
] as $expected) {
    if (!str_contains($routes, $expected)) {
        throw new RuntimeException('Admin update routes are incomplete: ' . $expected);
    }
}
if (
    ($manifest['permissions']['manage_updates']['default'] ?? null) !== false
    || isset($manifest['roles'])
) {
    throw new RuntimeException('Admin update permission defaults are unsafe.');
}
foreach (['validateData(', 'in_list[check]', 'in_list[dashboard]', 'isAJAX()', 'setJSON(', "setHeader('Cache-Control', 'no-store')", 'updatePreflight', 'cmsAuditLogger'] as $expected) {
    if (!str_contains($controller, $expected)) {
        throw new RuntimeException('Admin update controller is incomplete: ' . $expected);
    }
}
foreach (['data-admin-update-widget', 'data-update-status', 'data-update-remote-version', 'data-update-checked-at'] as $expected) {
    if (!str_contains($dashboardTemplate, $expected)) {
        throw new RuntimeException('Dashboard update widget is incomplete: ' . $expected);
    }
}
foreach (['data-admin-update-check', "'X-Requested-With': 'XMLHttpRequest'", 'response.json()', 'updateCsrf(', 'textContent'] as $expected) {
    if (!str_contains($template . $adminJavascript, $expected)) {
        throw new RuntimeException('AJAX update checking is incomplete: ' . $expected);
    }
}
foreach (['in_list[install]', 'updateInstaller', "'admin/updates/install'"] as $expected) {
    if (!str_contains($controller . $routes, $expected)) {
        throw new RuntimeException('Admin update installation is incomplete: ' . $expected);
    }
}
foreach ([
    'ReleaseSignatureVerifier',
    'createCheckpoint()',
    'UpdateMaintenanceMode',
    'ReleaseFileTransaction',
    'migrateTo(',
] as $expected) {
    if (!str_contains($installerSource, $expected)) {
        throw new RuntimeException('The update transaction is incomplete: ' . $expected);
    }
}
foreach (['ZipArchive::RDONLY', 'getExternalAttributesIndex', 'getStream(', 'hash_init'] as $expected) {
    if (!str_contains($stagerSource, $expected)) {
        throw new RuntimeException('Secure release staging is incomplete: ' . $expected);
    }
}
foreach ([
    'CURLOPT_FOLLOWLOCATION => false',
    'CURLOPT_PROTOCOLS => CURLPROTO_HTTPS',
    'release-assets.githubusercontent.com',
    'LOW_SPEED_TIME',
] as $expected) {
    if (!str_contains($downloaderSource, $expected)) {
        throw new RuntimeException('Secure release downloading is incomplete: ' . $expected);
    }
}
foreach (['data-poll', '<script', 'style='] as $forbidden) {
    if (str_contains($template, $forbidden)) {
        throw new RuntimeException('Admin update template contains forbidden inline behavior.');
    }
}

$temporaryRoot = sys_get_temp_dir()
    . DIRECTORY_SEPARATOR
    . 'fusiongen-update-contract-'
    . bin2hex(random_bytes(8));
if (!mkdir($temporaryRoot, 0700, true)) {
    throw new RuntimeException('Update contract temporary directory could not be created.');
}
try {
    $statusPath = $temporaryRoot
        . DIRECTORY_SEPARATOR
        . 'update'
        . DIRECTORY_SEPARATOR
        . 'check.json';
    $store = new UpdateCheckStore($statusPath, $temporaryRoot);
    $store->write([
        'status' => 'available',
        'checkedAt' => 1,
        'lastSuccessfulCheckAt' => 1,
        'localVersion' => '3.0.0-dev',
        'remoteVersion' => '3.0.0',
        'releaseUrl' => 'https://github.com/FusionGen/FusionGEN/releases/tag/v3.0.0',
        'etag' => '"test"',
        'failure' => '',
        'assets' => [],
        'source' => $release->sourceId(),
    ], '3.0.0-dev');
    $stored = $store->read('3.0.0-dev');
    if (
        ($stored['status'] ?? null) !== 'available'
        || ($stored['remoteVersion'] ?? null) !== '3.0.0'
        || !is_file($statusPath)
    ) {
        throw new RuntimeException('Update status was not stored safely.');
    }
    if (($store->read('3.0.0-dev', $release->sourceId())['status'] ?? '') !== 'available'
        || ($store->read('3.0.0-dev', str_repeat('b', 64))['status'] ?? '') !== 'never') {
        throw new RuntimeException('Update cache and ETag must not survive a source change.');
    }

    foreach (['../main', '', 'bad:branch'] as $invalidBranch) {
        $metadata = json_decode((string) file_get_contents($root . '/fusiongen.json'), true, 8, JSON_THROW_ON_ERROR);
        $metadata['branch'] = $invalidBranch;
        $metadataPath = $temporaryRoot . '/invalid-metadata.json';
        file_put_contents($metadataPath, json_encode($metadata, JSON_THROW_ON_ERROR));
        try {
            InstalledRelease::fromFile($metadataPath);
            throw new LogicException('An unsafe update branch was accepted.');
        } catch (RuntimeException) {
            // Metadata with unsafe/malformed branch names is rejected.
        }
    }

    $releaseFiles = [
        'app/example.php' => '<?php return \'new\';',
        'app/Config/fusion.php' => '<?php return [\'title\' => \'new\'];',
        'fusiongen.json' => (string) file_get_contents($root . '/fusiongen.json'),
    ];
    $manifestData = [
        'schema' => 1,
        'product' => 'FusionGEN',
        'version' => '3.0.0',
        'databaseMigration' => '2026-09-02-000002',
        'package' => [
            'name' => 'fusiongen-3.0.0.zip',
            'size' => 123,
            'digest' => 'sha256:' . str_repeat('a', 64),
        ],
        'files' => array_map(
            static fn (string $path, string $contents): array => [
                'path' => $path,
                'size' => strlen($contents),
                'digest' => 'sha256:' . hash('sha256', $contents),
                'preserve' => false,
            ],
            array_keys($releaseFiles),
            array_values($releaseFiles),
        ),
        'delete' => ['app/obsolete.php'],
    ];
    $manifestJson = json_encode(
        $manifestData,
        JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
    );
    $manifestData['files'][1]['preserve'] = true;
    $manifestJson = json_encode(
        $manifestData,
        JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
    );
    $releaseManifest = ReleaseManifest::fromJson($manifestJson, '3.0.0');
    if (
        $releaseManifest->packageName !== 'fusiongen-3.0.0.zip'
        || count($releaseManifest->files) !== 3
    ) {
        throw new RuntimeException('A valid signed release manifest was rejected.');
    }
    foreach (['../escape.php', 'app/CON.php', 'app/bad?.php'] as $unsafePath) {
        $unsafe = $manifestData;
        $unsafe['files'][0]['path'] = $unsafePath;
        try {
            ReleaseManifest::fromJson(
                json_encode($unsafe, JSON_THROW_ON_ERROR),
                '3.0.0',
            );
            throw new RuntimeException('An unsafe release path was accepted.');
        } catch (RuntimeException $exception) {
            if ($exception->getMessage() === 'An unsafe release path was accepted.') {
                throw $exception;
            }
        }
    }

    $key = openssl_pkey_new([
        'private_key_bits' => 3072,
        'private_key_type' => OPENSSL_KEYTYPE_RSA,
    ]);
    $keyDetails = $key !== false ? openssl_pkey_get_details($key) : false;
    $signature = '';
    if (
        $key === false
        || !is_array($keyDetails)
        || !is_string($keyDetails['key'] ?? null)
        || !openssl_sign($manifestJson, $signature, $key, OPENSSL_ALGO_SHA256)
    ) {
        throw new RuntimeException('The test release signing key could not be generated.');
    }
    $publicKeyPath = $temporaryRoot . DIRECTORY_SEPARATOR . 'update-public.pem';
    file_put_contents($publicKeyPath, $keyDetails['key']);
    $verifier = new ReleaseSignatureVerifier($publicKeyPath);
    $verifier->verify($manifestJson, base64_encode($signature));
    try {
        $verifier->verify($manifestJson . ' ', base64_encode($signature));
        throw new RuntimeException('A modified signed manifest was accepted.');
    } catch (RuntimeException $exception) {
        if ($exception->getMessage() === 'A modified signed manifest was accepted.') {
            throw $exception;
        }
    }

    $liveRoot = $temporaryRoot . DIRECTORY_SEPARATOR . 'live';
    $stageRoot = $temporaryRoot . DIRECTORY_SEPARATOR . 'stage';
    mkdir($liveRoot . DIRECTORY_SEPARATOR . 'app', 0700, true);
    mkdir($stageRoot . DIRECTORY_SEPARATOR . 'app', 0700, true);
    mkdir($liveRoot . DIRECTORY_SEPARATOR . 'app/Config', 0700, true);
    file_put_contents($liveRoot . DIRECTORY_SEPARATOR . 'app/example.php', 'old');
    file_put_contents($liveRoot . DIRECTORY_SEPARATOR . 'app/obsolete.php', 'keep');
    file_put_contents(
        $liveRoot . DIRECTORY_SEPARATOR . 'app/Config/fusion.php',
        '<?php return [\'title\' => \'operator\'];',
    );
    foreach ($releaseFiles as $path => $contents) {
        $destination = $stageRoot
            . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, $path);
        if (!is_dir(dirname($destination))) {
            mkdir(dirname($destination), 0700, true);
        }
        file_put_contents($destination, $contents);
    }
    $pathPolicy = new UpdatePathPolicy(
        $liveRoot,
        ['app', 'modules'],
        ['fusiongen.json'],
    );
    if (
        !$pathPolicy->mayPreserve('modules/new_module/Config/Settings.php')
        || $pathPolicy->mayPreserve('modules/new_module/Config/Services.php')
    ) {
        throw new RuntimeException('New module operator configuration policy is invalid.');
    }
    try {
        $pathPolicy->destination('app/Config/fusion.php');
        throw new RuntimeException('An operator configuration was accepted as an update target.');
    } catch (RuntimeException $exception) {
        if ($exception->getMessage() === 'An operator configuration was accepted as an update target.') {
            throw $exception;
        }
    }
    $transaction = new ReleaseFileTransaction(
        $temporaryRoot . DIRECTORY_SEPARATOR . 'transactions',
        $pathPolicy,
    );
    try {
        $transaction->apply(
            $stageRoot,
            $releaseManifest,
            static fn (): never => throw new RuntimeException('migration failed'),
        );
        throw new RuntimeException('A simulated migration failure was ignored.');
    } catch (RuntimeException $exception) {
        if ($exception->getMessage() === 'A simulated migration failure was ignored.') {
            throw $exception;
        }
    }
    if (
        file_get_contents($liveRoot . DIRECTORY_SEPARATOR . 'app/example.php') !== 'old'
        || file_get_contents($liveRoot . DIRECTORY_SEPARATOR . 'app/obsolete.php') !== 'keep'
        || !str_contains(
            (string) file_get_contents($liveRoot . DIRECTORY_SEPARATOR . 'app/Config/fusion.php'),
            'operator',
        )
        || is_file($liveRoot . DIRECTORY_SEPARATOR . 'fusiongen.json')
    ) {
        throw new RuntimeException('A failed update did not restore the original files.');
    }
    $transaction->finish();
    $transaction->apply($stageRoot, $releaseManifest, static fn (): null => null);
    if (
        file_get_contents($liveRoot . DIRECTORY_SEPARATOR . 'app/example.php')
            !== $releaseFiles['app/example.php']
        || is_file($liveRoot . DIRECTORY_SEPARATOR . 'app/obsolete.php')
        || !is_file($liveRoot . DIRECTORY_SEPARATOR . 'fusiongen.json')
        || !str_contains(
            (string) file_get_contents($liveRoot . DIRECTORY_SEPARATOR . 'app/Config/fusion.php'),
            'operator',
        )
    ) {
        throw new RuntimeException('A successful update did not preserve operator configuration.');
    }
    $transaction->finish();

    $maintenance = new UpdateMaintenanceMode(
        $temporaryRoot . DIRECTORY_SEPARATOR . 'update/maintenance.lock',
    );
    $maintenance->enable('3.0.0');
    if (!$maintenance->isEnabled()) {
        throw new RuntimeException('Update maintenance mode was not enabled.');
    }
    $maintenance->disable();
    if ($maintenance->isEnabled()) {
        throw new RuntimeException('Update maintenance mode was not disabled.');
    }

    foreach (['app', 'modules', 'public', 'themes', 'vendor'] as $directory) {
        mkdir($temporaryRoot . DIRECTORY_SEPARATOR . $directory, 0700, true);
    }
    foreach (['composer.json', 'composer.lock', 'spark', 'fusiongen.json'] as $file) {
        file_put_contents($temporaryRoot . DIRECTORY_SEPARATOR . $file, 'test');
    }
    $preflight = new UpdateFilesystemPreflight(
        $temporaryRoot . DIRECTORY_SEPARATOR,
        ['app', 'modules', 'public', 'themes', 'vendor'],
        ['composer.json', 'composer.lock', 'spark', 'fusiongen.json'],
    );
    $ready = $preflight->inspect();
    if (($ready['ready'] ?? null) !== true || ($ready['issueCount'] ?? -1) !== 0) {
        throw new RuntimeException('Writable update paths were rejected.');
    }
    unlink($temporaryRoot . DIRECTORY_SEPARATOR . 'composer.lock');
    $blocked = $preflight->inspect();
    if (($blocked['ready'] ?? null) !== false || ($blocked['issueCount'] ?? 0) < 1) {
        throw new RuntimeException('A missing update path was not reported.');
    }

    $compile = $temporaryRoot . DIRECTORY_SEPARATOR . 'smarty';
    $renderer = new SmartyRenderer($compile);
    $output = $renderer->render(
        $root . '/modules/admin/Views',
        'update_index.tpl',
        [
            'installed' => [
                'version' => '3.0.0-dev',
                'channel' => 'Stable',
                'repository' => '<unsafe>',
                'databaseMigration' => '2026-09-02-000002',
                'php' => '>=8.2',
                'codeIgniter' => '4.7.4',
            ],
            'updateStatus' => [
                'label' => 'Available',
                'remoteVersion' => '3.0.0',
                'releaseUrl' => 'https://github.com/FusionGen/FusionGEN/releases/tag/v3.0.0',
                'checkedAt' => 'now',
                'lastSuccessfulCheckAt' => 'now',
            ],
            'preflight' => array_replace($blocked, [
                'issues' => [['path' => '<unsafe>', 'reason' => 'Missing']],
            ]),
            'checkUrl' => '/admin/updates/check',
            'preflightUrl' => '/admin/updates/preflight',
            'installUrl' => '/admin/updates/install',
            'canInstall' => false,
            'trustConfigured' => false,
            'csrfName' => 'csrf_test',
            'csrfHash' => 'csrf_hash',
            'errors' => [],
            'hasErrors' => false,
            'message' => '',
            'hasMessage' => false,
            'text' => array_fill_keys([
                'updatesTitle',
                'updateCurrentVersion',
                'updateLatestVersion',
                'updateStatusLabel',
                'updateChannel',
                'updateRepository',
                'updateDatabaseMigration',
                'updatePhpRequirement',
                'updateCodeIgniterVersion',
                'updateCheckedAt',
                'updateLastSuccessfulCheck',
                'updateCheckNow',
                'updateCheckFailed',
                'updateReleasePage',
                'updatePreflightTitle',
                'updatePreflightLoading',
                'updatePreflightLoadFailed',
                'updatePreflightReady',
                'updatePreflightBlocked',
                'updatePlatform',
                'updateProcessUser',
                'updatePath',
                'updateProblem',
                'updateIssuesTruncated',
                'updateProtectedConfigs',
                'updateInstallUnavailable',
                'updateSigningKeyMissing',
                'updateInstallNow',
                'updateInstallWarning',
            ], 'Text'),
        ],
        false,
    );
    if (
        !str_contains($output, '/admin/updates/check')
        || !str_contains($output, '/admin/updates/preflight')
        || !str_contains($output, '&lt;unsafe&gt;')
        || str_contains($output, '<unsafe>')
    ) {
        throw new RuntimeException('Admin update view did not render safely.');
    }
} finally {
    if (is_dir($temporaryRoot)) {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(
                $temporaryRoot,
                FilesystemIterator::SKIP_DOTS,
            ),
            RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($iterator as $entry) {
            $entry->isDir() ? rmdir($entry->getPathname()) : unlink($entry->getPathname());
        }
        rmdir($temporaryRoot);
    }
}

$languageKeys = [
    'updatesTitle',
    'manageUpdatesDescription',
    'automaticUpdateChecks',
    'updateStatusAvailable',
    'updateNoPublishedRelease',
    'updatePreflightBlocked',
    'updateIssueNotWritable',
    'updateInstallNow',
    'updateMaintenanceText',
    'updateChecking',
    'updateOpen',
];
foreach (['en', 'fr', 'es', 'ro', 'de'] as $locale) {
    $language = require $root . '/modules/admin/Language/' . $locale . '/Admin.php';
    foreach ($languageKeys as $key) {
        if (!is_string($language[$key] ?? null) || $language[$key] === '') {
            throw new RuntimeException('Missing update translation: ' . $locale . '.' . $key);
        }
    }
}

echo 'FusionGEN update-system contract passed.' . PHP_EOL;
