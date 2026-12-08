<?php

declare(strict_types=1);

namespace FusionGen\Updates;

use FusionGen\Modules\ModuleDiscovery;
use FusionGen\Modules\ModuleManager;
use Modules\Admin\Services\CmsBackupManager;
use RuntimeException;
use Throwable;

/** Coordinates the fail-closed, manually initiated FusionGEN update transaction. */
final class UpdateInstaller
{
    public function __construct(
        private readonly GitHubReleaseChecker $checker,
        private readonly InstalledRelease $installed,
        private readonly UpdateFilesystemPreflight $preflight,
        private readonly ReleaseSignatureVerifier $signature,
        private readonly SecureReleaseDownloader $downloader,
        private readonly ReleasePackageStager $stager,
        private readonly ReleaseFileTransaction $files,
        private readonly UpdateMaintenanceMode $maintenance,
        private readonly UpdateMigrationRunner $migrations,
        private readonly ModuleDiscovery $moduleDiscovery,
        private readonly ModuleManager $modules,
        private readonly CmsBackupManager $backups,
        private readonly string $workspaceRoot,
        private readonly string $lockPath,
    ) {
    }

    public function isReady(): bool
    {
        $status = $this->checker->status();

        return ($status['status'] ?? null) === 'available'
            && $this->signature->isConfigured()
            && ($this->preflight->inspect(true)['ready'] ?? false) === true;
    }

    public function hasTrustRoot(): bool
    {
        return $this->signature->isConfigured();
    }

    /** @return array{version: string, backup: string} */
    public function install(string $confirmedVersion): array
    {
        $lock = $this->lock();
        $workspace = '';
        $checkpoint = null;
        $maintenanceEnabled = false;
        $applied = false;
        try {
            $status = $this->checker->check(true);
            $version = is_string($status['remoteVersion'] ?? null)
                ? $status['remoteVersion']
                : '';
            if (
                ($status['status'] ?? null) !== 'available'
                || !hash_equals($confirmedVersion, $version)
                || version_compare($version, $this->installed->version, '<=')
            ) {
                throw new RuntimeException('The confirmed FusionGEN release is no longer available.');
            }
            if (!$this->signature->isConfigured()) {
                throw new RuntimeException('The FusionGEN update signing key is unavailable.');
            }
            $preflight = $this->preflight->inspect(true);
            if (($preflight['ready'] ?? false) !== true) {
                throw new RuntimeException('The filesystem is not ready for a FusionGEN update.');
            }

            $assets = $this->assets($status['assets'] ?? null, $version);
            $workspace = $this->workspace($version);
            $manifestPath = $workspace . DIRECTORY_SEPARATOR . $assets['manifest']['name'];
            $signaturePath = $workspace . DIRECTORY_SEPARATOR . $assets['signature']['name'];
            $packagePath = $workspace . DIRECTORY_SEPARATOR . $assets['package']['name'];
            $this->download($assets['manifest'], $manifestPath);
            $this->download($assets['signature'], $signaturePath);

            $manifestJson = $this->read($manifestPath, 1_048_576);
            $encodedSignature = $this->read($signaturePath, 8_192);
            $this->signature->verify($manifestJson, $encodedSignature);
            $manifest = ReleaseManifest::fromJson($manifestJson, $version);
            if (
                $manifest->packageName !== $assets['package']['name']
                || $manifest->packageSize !== $assets['package']['size']
                || !hash_equals($manifest->packageDigest, $assets['package']['digest'])
            ) {
                throw new RuntimeException('The signed manifest and GitHub package metadata differ.');
            }

            $this->download($assets['package'], $packagePath);
            $stage = $this->stager->stage($packagePath, $manifest);
            $this->validateStagedRelease($stage, $manifest);

            $this->maintenance->enable($version);
            $maintenanceEnabled = true;
            $checkpoint = $this->backups->createCheckpoint();
            $this->files->apply(
                $stage,
                $manifest,
                fn (): null => $this->migrate($manifest->databaseMigration),
            );
            $applied = true;
            $this->maintenance->disable();
            $maintenanceEnabled = false;
            $this->files->finish();

            return ['version' => $version, 'backup' => $checkpoint['name']];
        } catch (Throwable $exception) {
            if (!$applied && is_array($checkpoint)) {
                try {
                    $this->backups->restore($checkpoint['id']);
                    $this->moduleDiscovery->clearCache();
                    $this->modules->reconcile();
                } catch (Throwable $restoreException) {
                    log_message('critical', 'FusionGEN update database rollback failed: {type}', [
                        'type' => $restoreException::class,
                    ]);
                    throw new RuntimeException(
                        'The update failed and the CMS database could not be restored automatically.',
                        0,
                        $restoreException,
                    );
                }
            }
            if ($maintenanceEnabled) {
                try {
                    $this->maintenance->disable();
                } catch (Throwable $maintenanceException) {
                    log_message('critical', 'FusionGEN update maintenance cleanup failed: {type}', [
                        'type' => $maintenanceException::class,
                    ]);
                }
            }
            throw $exception;
        } finally {
            if ($workspace !== '') {
                $this->remove($workspace);
            }
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /**
     * @return array{
     *   package: array{name: string, url: string, digest: string, size: int},
     *   manifest: array{name: string, url: string, digest: string, size: int},
     *   signature: array{name: string, url: string, digest: string, size: int}
     * }
     */
    private function assets(mixed $assets, string $version): array
    {
        if (!is_array($assets) || count($assets) !== 3) {
            throw new RuntimeException('The FusionGEN release assets are incomplete.');
        }
        $expected = [
            'fusiongen-' . $version . '.zip' => 'package',
            'fusiongen-' . $version . '.manifest.json' => 'manifest',
            'fusiongen-' . $version . '.sig' => 'signature',
        ];
        $result = [];
        foreach ($assets as $asset) {
            $name = is_array($asset) && is_string($asset['name'] ?? null)
                ? $asset['name']
                : '';
            $type = $expected[$name] ?? null;
            if (
                !is_string($type)
                || isset($result[$type])
                || !is_string($asset['url'] ?? null)
                || !is_string($asset['digest'] ?? null)
                || !is_int($asset['size'] ?? null)
            ) {
                throw new RuntimeException('The FusionGEN release assets are invalid.');
            }
            $result[$type] = $asset;
        }
        if (count($result) !== 3) {
            throw new RuntimeException('The FusionGEN release assets are incomplete.');
        }

        return $result;
    }

    /** @param array{name: string, url: string, digest: string, size: int} $asset */
    private function download(array $asset, string $destination): void
    {
        $this->downloader->download(
            $asset['url'],
            $destination,
            $asset['size'],
            $asset['digest'],
        );
    }

    private function validateStagedRelease(string $stage, ReleaseManifest $manifest): void
    {
        $release = InstalledRelease::fromFile(
            $stage . DIRECTORY_SEPARATOR . 'fusiongen.json',
        );
        if (
            $release->version !== $manifest->version
            || $release->databaseMigration !== $manifest->databaseMigration
            || $release->repository !== $this->installed->repository
            || $release->channel !== $this->installed->channel
        ) {
            throw new RuntimeException('The staged FusionGEN metadata is inconsistent.');
        }
        $minimumPhp = substr($release->phpConstraint, 2);
        if (version_compare(PHP_VERSION, $minimumPhp, '<')) {
            throw new RuntimeException('The server PHP version is too old for this FusionGEN release.');
        }
    }

    private function migrate(string $target): null
    {
        $this->migrations->migrateTo($target);
        $this->moduleDiscovery->clearCache();
        $this->modules->reconcile();

        return null;
    }

    private function workspace(string $version): string
    {
        if (
            (!is_dir($this->workspaceRoot)
                && !mkdir($this->workspaceRoot, 0700, true)
                && !is_dir($this->workspaceRoot))
            || is_link($this->workspaceRoot)
        ) {
            throw new RuntimeException('The update workspace is unavailable.');
        }
        $workspace = rtrim($this->workspaceRoot, '/\\')
            . DIRECTORY_SEPARATOR
            . $version
            . '-'
            . bin2hex(random_bytes(8));
        if (!mkdir($workspace, 0700)) {
            throw new RuntimeException('The update workspace could not be created.');
        }

        return $workspace;
    }

    private function read(string $path, int $maximum): string
    {
        if (!is_file($path) || is_link($path)) {
            throw new RuntimeException('A downloaded release asset is unavailable.');
        }
        $size = filesize($path);
        $contents = is_int($size) && $size <= $maximum
            ? file_get_contents($path)
            : false;
        if (!is_string($contents) || $contents === '') {
            throw new RuntimeException('A downloaded release asset could not be read safely.');
        }

        return $contents;
    }

    /** @return resource */
    private function lock()
    {
        $directory = dirname($this->lockPath);
        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new RuntimeException('The update installation lock directory could not be created.');
        }
        if (is_link($directory) || is_link($this->lockPath)) {
            throw new RuntimeException('The update installation lock path is unsafe.');
        }
        $lock = fopen($this->lockPath, 'c+b');
        if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
            if (is_resource($lock)) {
                fclose($lock);
            }
            throw new RuntimeException('Another FusionGEN update is already running.');
        }
        @chmod($this->lockPath, 0600);

        return $lock;
    }

    private function remove(string $directory): void
    {
        if (!is_dir($directory) || is_link($directory)) {
            return;
        }
        foreach (scandir($directory) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $path = $directory . DIRECTORY_SEPARATOR . $entry;
            if (is_dir($path) && !is_link($path)) {
                $this->remove($path);
            } else {
                @unlink($path);
            }
        }
        @rmdir($directory);
    }
}
