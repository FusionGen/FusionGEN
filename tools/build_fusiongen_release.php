<?php

declare(strict_types=1);

namespace FusionGen\Tools;

use FilesystemIterator;
use FusionGen\Updates\InstalledRelease;
use FusionGen\Updates\ReleaseManifest;
use FusionGen\Updates\UpdatePathPolicy;
use OpenSSLAsymmetricKey;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use Throwable;
use ZipArchive;

require dirname(__DIR__) . '/vendor/autoload.php';

const RELEASE_DIRECTORIES = ['app', 'install', 'modules', 'public', 'themes', 'vendor'];
const RELEASE_FILES = [
    '.env.example',
    '.htaccess',
    'composer.json',
    'composer.lock',
    'fusiongen.json',
    'LICENSE',
    'spark',
];

try {
    exit(buildRelease());
} catch (Throwable $exception) {
    fwrite(STDERR, 'Release build failed: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}

function buildRelease(): int
{
    if (!class_exists(ZipArchive::class)) {
        throw new RuntimeException('The ZIP extension is required to build a release.');
    }
    $options = getopt('', ['output:', 'private-key:', 'delete-file::']);
    $output = absoluteDirectory((string) ($options['output'] ?? ''));
    $privateKeyPath = realpath((string) ($options['private-key'] ?? ''));
    $passphrase = getenv('FUSIONGEN_UPDATE_KEY_PASSPHRASE');
    if ($privateKeyPath === false || !is_file($privateKeyPath) || is_link($privateKeyPath)) {
        throw new RuntimeException('The private signing key path is invalid.');
    }
    if (!is_string($passphrase) || strlen($passphrase) < 16) {
        throw new RuntimeException('FUSIONGEN_UPDATE_KEY_PASSPHRASE is missing or too short.');
    }

    $root = realpath(dirname(__DIR__));
    if ($root === false) {
        throw new RuntimeException('The FusionGEN repository root is unavailable.');
    }
    if (isWithin($privateKeyPath, $root)) {
        throw new RuntimeException('The private signing key must remain outside the repository.');
    }
    assertCleanTrackedWorktree($root);
    assertVendorMatchesLock($root);

    $installed = InstalledRelease::fromFile($root . DIRECTORY_SEPARATOR . 'fusiongen.json');
    if (str_contains($installed->version, '-')) {
        throw new RuntimeException('A development version cannot be published as a stable release.');
    }
    $tag = getenv('GITHUB_REF_NAME');
    if (is_string($tag) && $tag !== '' && $tag !== 'v' . $installed->version) {
        throw new RuntimeException('The Git tag and fusiongen.json version do not match.');
    }

    $policy = new UpdatePathPolicy($root, RELEASE_DIRECTORIES, RELEASE_FILES);
    $files = releaseFiles($root, $policy);
    $delete = deletePaths($options['delete-file'] ?? null, $policy);
    $version = $installed->version;
    $packageName = 'fusiongen-' . $version . '.zip';
    $manifestName = 'fusiongen-' . $version . '.manifest.json';
    $signatureName = 'fusiongen-' . $version . '.sig';
    foreach ([$packageName, $manifestName, $signatureName] as $name) {
        if (file_exists($output . DIRECTORY_SEPARATOR . $name)) {
            throw new RuntimeException('A release output file already exists: ' . $name);
        }
    }

    $packagePath = $output . DIRECTORY_SEPARATOR . $packageName;
    writeArchive($packagePath, $files);
    $manifestFiles = [];
    foreach ($files as $relative => $absolute) {
        $size = filesize($absolute);
        $digest = hash_file('sha256', $absolute);
        if (!is_int($size) || !is_string($digest)) {
            throw new RuntimeException('A release source file could not be measured.');
        }
        $manifestFiles[] = [
            'path' => $relative,
            'size' => $size,
            'digest' => 'sha256:' . $digest,
            'preserve' => $policy->isProtected($relative),
        ];
    }
    $packageSize = filesize($packagePath);
    $packageDigest = hash_file('sha256', $packagePath);
    if (!is_int($packageSize) || !is_string($packageDigest)) {
        throw new RuntimeException('The release package could not be measured.');
    }
    $manifest = json_encode([
        'schema' => 1,
        'product' => 'FusionGEN',
        'version' => $version,
        'databaseMigration' => $installed->databaseMigration,
        'package' => [
            'name' => $packageName,
            'size' => $packageSize,
            'digest' => 'sha256:' . $packageDigest,
        ],
        'files' => $manifestFiles,
        'delete' => $delete,
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . PHP_EOL;
    ReleaseManifest::fromJson($manifest, $version);

    $privatePem = file_get_contents($privateKeyPath);
    $privateKey = is_string($privatePem)
        ? @openssl_pkey_get_private($privatePem, $passphrase)
        : false;
    if (!$privateKey instanceof OpenSSLAsymmetricKey) {
        throw new RuntimeException('The private signing key or its passphrase is invalid.');
    }
    assertTrustRootMatches($root, $privateKey);
    $signature = '';
    if (!openssl_sign($manifest, $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
        throw new RuntimeException('The release manifest could not be signed.');
    }

    writeExclusive($output . DIRECTORY_SEPARATOR . $manifestName, $manifest);
    writeExclusive(
        $output . DIRECTORY_SEPARATOR . $signatureName,
        base64_encode($signature) . PHP_EOL,
    );
    fwrite(STDOUT, 'Built signed FusionGEN ' . $version . ' release.' . PHP_EOL);

    return 0;
}

/** @return array<string, string> */
function releaseFiles(string $root, UpdatePathPolicy $policy): array
{
    $tracked = gitOutput($root, ['ls-files', '-z']);
    $candidates = array_filter(explode("\0", $tracked), static fn (string $path): bool => $path !== '');
    $files = [];
    foreach ($candidates as $relative) {
        $relative = str_replace('\\', '/', $relative);
        if (str_starts_with($relative, 'vendor/')) {
            continue;
        }
        if (!$policy->isManaged($relative)) {
            continue;
        }
        $absolute = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
        addReleaseFile($files, $relative, $absolute);
    }

    $vendor = $root . DIRECTORY_SEPARATOR . 'vendor';
    if (!is_dir($vendor)) {
        throw new RuntimeException('Composer dependencies are missing from vendor/.');
    }
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($vendor, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::LEAVES_ONLY,
    );
    foreach ($iterator as $entry) {
        if ($entry->isLink()) {
            throw new RuntimeException('Symbolic links are forbidden in release packages.');
        }
        if (!$entry->isFile()) {
            continue;
        }
        $absolute = $entry->getPathname();
        $relative = str_replace('\\', '/', substr($absolute, strlen($root) + 1));
        addReleaseFile($files, $relative, $absolute);
    }
    ksort($files, SORT_STRING);

    return $files;
}

/** @param array<string, string> $files */
function addReleaseFile(array &$files, string $relative, string $absolute): void
{
    if (is_link($absolute) || !is_file($absolute) || !is_readable($absolute)) {
        throw new RuntimeException('A release source path is not a readable regular file: ' . $relative);
    }
    $key = strtolower($relative);
    foreach (array_keys($files) as $existing) {
        if (strtolower($existing) === $key) {
            throw new RuntimeException('A release path is duplicated case-insensitively: ' . $relative);
        }
    }
    $files[$relative] = $absolute;
}

/** @param array<string, string> $files */
function writeArchive(string $path, array $files): void
{
    $archive = new ZipArchive();
    if ($archive->open($path, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
        throw new RuntimeException('The release ZIP could not be created.');
    }
    $complete = false;
    try {
        foreach ($files as $relative => $absolute) {
            if (!$archive->addFile($absolute, $relative)) {
                throw new RuntimeException('A release file could not be added: ' . $relative);
            }
            $archive->setMtimeName($relative, 315_532_800);
        }
        $complete = true;
    } finally {
        $archive->close();
        if (!$complete) {
            @unlink($path);
        }
    }
}

/** @return list<string> */
function deletePaths(mixed $path, UpdatePathPolicy $policy): array
{
    if (!is_string($path) || $path === '') {
        return [];
    }
    $json = file_get_contents($path);
    $paths = is_string($json)
        ? json_decode($json, true, 8, JSON_THROW_ON_ERROR)
        : null;
    if (!is_array($paths) || !array_is_list($paths)) {
        throw new RuntimeException('The release deletion file must contain a JSON list.');
    }
    foreach ($paths as $deletePath) {
        if (!is_string($deletePath)) {
            throw new RuntimeException('A release deletion path is invalid.');
        }
        $policy->destination($deletePath);
    }

    return $paths;
}

function assertTrustRootMatches(string $root, OpenSSLAsymmetricKey $privateKey): void
{
    $publicPath = $root
        . DIRECTORY_SEPARATOR
        . 'app/FusionGen/Updates/Trust/release-public.pem';
    $publicPem = file_get_contents($publicPath);
    $publicKey = is_string($publicPem) ? @openssl_pkey_get_public($publicPem) : false;
    $privateDetails = openssl_pkey_get_details($privateKey);
    $publicDetails = $publicKey instanceof OpenSSLAsymmetricKey
        ? openssl_pkey_get_details($publicKey)
        : false;
    if (
        !is_array($privateDetails)
        || !is_array($publicDetails)
        || !hash_equals($privateDetails['key'], $publicDetails['key'])
    ) {
        throw new RuntimeException('The private key does not match the embedded FusionGEN trust root.');
    }
}

function assertCleanTrackedWorktree(string $root): void
{
    if (trim(gitOutput($root, [
        'status',
        '--porcelain',
        '--untracked-files=no',
        '--',
        '.',
        ':(exclude)vendor',
    ])) !== '') {
        throw new RuntimeException('Tracked files must be clean before building a release.');
    }
}

function assertVendorMatchesLock(string $root): void
{
    $lock = readJsonObject($root . DIRECTORY_SEPARATOR . 'composer.lock');
    $installed = readJsonObject(
        $root
        . DIRECTORY_SEPARATOR
        . 'vendor'
        . DIRECTORY_SEPARATOR
        . 'composer'
        . DIRECTORY_SEPARATOR
        . 'installed.json',
    );
    $lockedPackages = packageVersions($lock['packages'] ?? null);
    $installedPackages = packageVersions($installed['packages'] ?? null);
    $devPackages = $installed['dev-package-names'] ?? [];
    if (
        $lockedPackages === []
        || $lockedPackages !== $installedPackages
        || !is_array($devPackages)
        || $devPackages !== []
    ) {
        throw new RuntimeException('The production vendor tree does not match composer.lock.');
    }
}

/** @return array<string, string> */
function packageVersions(mixed $packages): array
{
    if (!is_array($packages) || !array_is_list($packages)) {
        throw new RuntimeException('Composer package metadata is invalid.');
    }
    $versions = [];
    foreach ($packages as $package) {
        $name = is_array($package) ? ($package['name'] ?? null) : null;
        $version = is_array($package) ? ($package['version'] ?? null) : null;
        if (
            !is_string($name)
            || preg_match('#^[a-z0-9_.-]+/[a-z0-9_.-]+$#D', $name) !== 1
            || !is_string($version)
            || $version === ''
            || isset($versions[$name])
        ) {
            throw new RuntimeException('Composer package metadata is invalid.');
        }
        $versions[$name] = $version;
    }
    ksort($versions, SORT_STRING);

    return $versions;
}

/** @return array<string, mixed> */
function readJsonObject(string $path): array
{
    $contents = is_file($path) && !is_link($path)
        ? file_get_contents($path)
        : false;
    $value = is_string($contents)
        ? json_decode($contents, true, 64, JSON_THROW_ON_ERROR)
        : null;
    if (!is_array($value) || array_is_list($value)) {
        throw new RuntimeException('Composer metadata is unavailable or invalid.');
    }

    return $value;
}

function gitOutput(string $root, array $arguments): string
{
    $command = ['git', '-C', $root, ...$arguments];
    $pipes = [];
    $process = proc_open($command, [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ], $pipes);
    if (!is_resource($process)) {
        throw new RuntimeException('Git could not be started.');
    }
    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $exitCode = proc_close($process);
    if ($exitCode !== 0 || !is_string($stdout)) {
        throw new RuntimeException('Git failed while selecting release files: ' . trim((string) $stderr));
    }

    return $stdout;
}

function absoluteDirectory(string $path): string
{
    if ($path === '') {
        throw new RuntimeException('The release output directory is required.');
    }
    if (!is_dir($path) && !mkdir($path, 0700, true) && !is_dir($path)) {
        throw new RuntimeException('The release output directory could not be created.');
    }
    $real = realpath($path);
    if ($real === false || is_link($path) || !is_writable($real)) {
        throw new RuntimeException('The release output directory is unsafe.');
    }

    return $real;
}

function writeExclusive(string $path, string $contents): void
{
    $handle = fopen($path, 'xb');
    if ($handle === false) {
        throw new RuntimeException('A release output file could not be created.');
    }
    try {
        if (fwrite($handle, $contents) !== strlen($contents)) {
            throw new RuntimeException('A release output file could not be written.');
        }
    } finally {
        fclose($handle);
    }
    @chmod($path, 0644);
}

function isWithin(string $path, string $root): bool
{
    $path = str_replace('\\', '/', $path);
    $root = rtrim(str_replace('\\', '/', $root), '/');
    if (PHP_OS_FAMILY === 'Windows') {
        $path = strtolower($path);
        $root = strtolower($root);
    }

    return str_starts_with($path . '/', $root . '/');
}
