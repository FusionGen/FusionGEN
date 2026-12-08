<?php

declare(strict_types=1);

namespace FusionGen\Modules;

use FusionGen\Packages\ManifestValidator;
use FusionGen\Packages\PackageType;
use FusionGen\Packages\PlatformRequirementChecker;
use RuntimeException;
use ZipArchive;

/**
 * Installs one validated native module archive without executing archive code.
 *
 * The caller must first validate the HTTP upload with CI4's uploaded-file
 * validation rules. Archives always use <module-slug>/ as their single root.
 */
final class ModuleArchiveInstaller
{
    private const MAX_FILES = 2500;
    private const MAX_ARCHIVE_BYTES = 52_428_800;
    private const MAX_FILE_BYTES = 10_485_760;
    private const MAX_MANIFEST_BYTES = 65_536;
    private const MAX_TOTAL_BYTES = 104_857_600;

    public function __construct(
        private readonly string $modulesRoot,
        private readonly ManifestValidator $manifestValidator,
        private readonly ?PlatformRequirementChecker $platform = null,
    ) {
    }

    public function install(string $archivePath): string
    {
        $archiveSize = is_file($archivePath) && !is_link($archivePath)
            ? filesize($archivePath)
            : false;
        if (!is_int($archiveSize) || $archiveSize < 1 || $archiveSize > self::MAX_ARCHIVE_BYTES) {
            throw new RuntimeException('The uploaded module archive is unavailable.');
        }

        $archive = new ZipArchive();
        if ($archive->open($archivePath, ZipArchive::RDONLY | ZipArchive::CHECKCONS) !== true) {
            throw new RuntimeException('The uploaded file is not a valid ZIP archive.');
        }

        try {
            [$slug, $manifest] = $this->validateArchive($archive);
            $root = realpath($this->modulesRoot);
            if ($root === false || !is_dir($root) || is_link($this->modulesRoot)) {
                throw new RuntimeException('The modules directory is unavailable.');
            }
            $destination = $root . DIRECTORY_SEPARATOR . $slug;
            if (file_exists($destination) || is_link($destination)) {
                throw new RuntimeException('A module with this identifier already exists.');
            }

            $stage = $root . DIRECTORY_SEPARATOR . '.module-upload-' . bin2hex(random_bytes(16));
            if (!mkdir($stage, 0700)) {
                throw new RuntimeException('The module staging directory could not be created.');
            }

            try {
                $this->extractArchive($archive, $stage);

                $source = $stage . DIRECTORY_SEPARATOR . $slug;
                $resolvedStage = realpath($stage);
                $resolvedSource = realpath($source);
                if (
                    $resolvedStage === false
                    || $resolvedSource === false
                    || !is_dir($resolvedSource)
                    || is_link($source)
                    || !str_starts_with($resolvedSource . DIRECTORY_SEPARATOR, $resolvedStage . DIRECTORY_SEPARATOR)
                ) {
                    throw new RuntimeException('The module archive has an invalid root directory.');
                }

                $this->manifestValidator->validate(PackageType::Module, $slug, $manifest);
                ($this->platform ?? PlatformRequirementChecker::current(
                    ROOTPATH . 'fusiongen.json',
                ))->assertCompatible($slug, $manifest);
                if (
                    file_exists($destination)
                    || is_link($destination)
                    || !rename($resolvedSource, $destination)
                ) {
                    throw new RuntimeException('The module could not be installed.');
                }
            } finally {
                $this->removeStage($stage, $root);
            }

            return $slug;
        } finally {
            $archive->close();
        }
    }

    /** @return array{0: string, 1: array<string, mixed>} */
    private function validateArchive(ZipArchive $archive): array
    {
        if ($archive->numFiles < 1 || $archive->numFiles > self::MAX_FILES) {
            throw new RuntimeException('The module archive contains an invalid number of files.');
        }

        $slug = null;
        $totalBytes = 0;
        $seen = [];
        for ($index = 0; $index < $archive->numFiles; $index++) {
            $stat = $archive->statIndex($index);
            $name = is_array($stat) ? ($stat['name'] ?? null) : null;
            $size = is_array($stat) ? ($stat['size'] ?? null) : null;
            if (!is_string($name) || !is_int($size) || !$this->isSafeEntryName($name)) {
                throw new RuntimeException('The module archive contains an unsafe path.');
            }
            $normalizedName = strtolower(rtrim($name, '/'));
            if (isset($seen[$normalizedName])) {
                throw new RuntimeException('The module archive contains a duplicate path.');
            }
            $seen[$normalizedName] = true;
            if ($size > self::MAX_FILE_BYTES || ($totalBytes += $size) > self::MAX_TOTAL_BYTES) {
                throw new RuntimeException('The module archive exceeds the allowed uncompressed size.');
            }
            if (!$this->isRegularEntry($archive, $index, str_ends_with($name, '/'))) {
                throw new RuntimeException('The module archive contains an unsupported file type.');
            }

            $segments = explode('/', $name);
            $root = $segments[0];
            if ($slug === null) {
                $slug = $root;
            } elseif ($slug !== $root) {
                throw new RuntimeException('The module archive must have exactly one module root directory.');
            }

            if (
                (isset($segments[1])
                    && strcasecmp($segments[1], 'Database') === 0
                    && $segments[1] !== 'Database')
                || (isset($segments[2])
                    && ($segments[1] ?? null) === 'Database'
                    && strcasecmp($segments[2], 'Migrations') === 0
                    && $segments[2] !== 'Migrations')
            ) {
                throw new RuntimeException('Module database directories use exact PSR-4 casing.');
            }
            if (
                ($segments[1] ?? null) === 'Database'
                && ($segments[2] ?? null) === 'Migrations'
                && !$this->isMigrationEntry($segments, $name)
            ) {
                throw new RuntimeException('The module archive contains an invalid migration path.');
            }
        }

        if ($slug === null || preg_match('/^[a-z][a-z0-9_-]*$/', $slug) !== 1) {
            throw new RuntimeException('The module archive has an invalid module structure.');
        }

        $contents = $archive->getFromName($slug . '/manifest.json');
        if (!is_string($contents)) {
            throw new RuntimeException('The module archive is missing manifest.json.');
        }
        if (strlen($contents) < 2 || strlen($contents) > self::MAX_MANIFEST_BYTES) {
            throw new RuntimeException('The module manifest has an invalid size.');
        }
        try {
            $manifest = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new RuntimeException('The module manifest is not valid JSON.', 0, $exception);
        }
        if (!is_array($manifest)) {
            throw new RuntimeException('The module manifest must contain an object.');
        }

        return [$slug, $manifest];
    }

    /** @param list<string> $segments */
    private function isMigrationEntry(array $segments, string $name): bool
    {
        if (str_ends_with($name, '/')) {
            return count($segments) <= 4;
        }

        return count($segments) === 4
            && preg_match(
                '/^\d{4}[-_]\d{2}[-_]\d{2}[-_]\d{6}_[A-Za-z][A-Za-z0-9_]*\.php$/',
                $segments[3],
            ) === 1;
    }

    private function isSafeEntryName(string $name): bool
    {
        if (
            $name === ''
            || strlen($name) > 240
            || str_contains($name, "\0")
            || str_contains($name, '\\')
            || str_contains($name, ':')
            || str_starts_with($name, '/')
            || preg_match('/[\x00-\x1F\x7F]/D', $name) === 1
        ) {
            return false;
        }

        $segments = explode('/', rtrim($name, '/'));
        if ($segments === [] || in_array('', $segments, true)) {
            return false;
        }
        foreach ($segments as $segment) {
            if (
                in_array($segment, ['.', '..'], true)
                || trim($segment, " .\t\n\r\0\x0B") !== $segment
                || $this->isWindowsDeviceName($segment)
                || in_array(strtolower($segment), ['.htaccess', '.user.ini', 'web.config'], true)
            ) {
                return false;
            }
        }

        return true;
    }

    private function isRegularEntry(
        ZipArchive $archive,
        int $index,
        bool $directory,
    ): bool
    {
        if (!$archive->getExternalAttributesIndex($index, $operationsSystem, $attributes)) {
            return true;
        }
        if ($operationsSystem !== ZipArchive::OPSYS_UNIX) {
            return true;
        }

        $type = ($attributes >> 16) & 0170000;

        return $directory
            ? in_array($type, [0, 0040000], true)
            : in_array($type, [0, 0100000], true);
    }

    private function isWindowsDeviceName(string $segment): bool
    {
        $basename = strtoupper(explode('.', $segment, 2)[0]);

        return in_array($basename, ['CON', 'PRN', 'AUX', 'NUL'], true)
            || preg_match('/^(?:COM|LPT)[1-9]$/D', $basename) === 1;
    }

    private function extractArchive(ZipArchive $archive, string $stage): void
    {
        for ($index = 0; $index < $archive->numFiles; $index++) {
            $stat = $archive->statIndex($index);
            $name = is_array($stat) ? ($stat['name'] ?? null) : null;
            $size = is_array($stat) ? ($stat['size'] ?? null) : null;
            if (!is_string($name) || !is_int($size)) {
                throw new RuntimeException('The module archive contains an invalid entry.');
            }

            $destination = $stage
                . DIRECTORY_SEPARATOR
                . str_replace('/', DIRECTORY_SEPARATOR, rtrim($name, '/'));
            if (str_ends_with($name, '/')) {
                $this->createDirectory($destination);

                continue;
            }

            $this->createDirectory(dirname($destination));
            $input = $archive->getStream($name);
            $output = fopen($destination, 'xb');
            if ($input === false || $output === false) {
                if (is_resource($input)) {
                    fclose($input);
                }
                if (is_resource($output)) {
                    fclose($output);
                }
                @unlink($destination);
                throw new RuntimeException('A module archive file could not be extracted.');
            }

            $written = 0;
            $failure = null;
            try {
                while (!feof($input)) {
                    $chunk = fread($input, 1_048_576);
                    if (!is_string($chunk) || ($chunk === '' && !feof($input))) {
                        throw new RuntimeException('A module archive file could not be read.');
                    }
                    if ($chunk === '') {
                        break;
                    }

                    $length = strlen($chunk);
                    if ($written + $length > $size || fwrite($output, $chunk) !== $length) {
                        throw new RuntimeException('A module archive file could not be extracted safely.');
                    }
                    $written += $length;
                }
            } catch (\Throwable $exception) {
                $failure = $exception;
            } finally {
                fclose($input);
                fclose($output);
            }
            if ($failure instanceof \Throwable) {
                @unlink($destination);
                throw $failure;
            }
            if ($written !== $size) {
                @unlink($destination);
                throw new RuntimeException('A module archive file has an invalid extracted size.');
            }
            @chmod($destination, 0600);
        }
    }

    private function createDirectory(string $directory): void
    {
        if (
            (is_dir($directory) || @mkdir($directory, 0700, true))
            && !is_link($directory)
        ) {
            return;
        }

        throw new RuntimeException('A module staging directory could not be created safely.');
    }

    private function removeStage(string $stage, string $root): void
    {
        if (
            dirname($stage) !== $root
            || !str_starts_with(basename($stage), '.module-upload-')
            || !is_dir($stage)
        ) {
            return;
        }

        $entries = scandir($stage);
        if ($entries === false) {
            return;
        }
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $path = $stage . DIRECTORY_SEPARATOR . $entry;
            if (is_dir($path) && !is_link($path)) {
                $this->removeTree($path);
            } elseif (is_file($path) || is_link($path)) {
                unlink($path);
            }
        }
        rmdir($stage);
    }

    private function removeTree(string $directory): void
    {
        foreach (scandir($directory) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $path = $directory . DIRECTORY_SEPARATOR . $entry;
            if (is_dir($path) && !is_link($path)) {
                $this->removeTree($path);
            } else {
                unlink($path);
            }
        }
        rmdir($directory);
    }
}
