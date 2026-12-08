<?php

declare(strict_types=1);

namespace FusionGen\Updates;

use RuntimeException;
use Throwable;
use ZipArchive;

/** Extracts only manifest-listed regular files and independently verifies each digest. */
final class ReleasePackageStager
{
    public function __construct(
        private readonly string $stagingRoot,
        private readonly UpdatePathPolicy $paths,
    ) {
    }

    public function stage(string $archivePath, ReleaseManifest $manifest): string
    {
        if (!class_exists(ZipArchive::class) || !is_file($archivePath) || is_link($archivePath)) {
            throw new RuntimeException('The verified release archive is unavailable.');
        }
        $this->ensureRoot();
        $stage = rtrim($this->stagingRoot, '/\\')
            . DIRECTORY_SEPARATOR
            . $manifest->version
            . '-'
            . bin2hex(random_bytes(8));
        if (!mkdir($stage, 0700) || is_link($stage)) {
            throw new RuntimeException('The release staging directory could not be created.');
        }

        $archive = new ZipArchive();
        if ($archive->open($archivePath, ZipArchive::RDONLY) !== true) {
            $this->remove($stage);
            throw new RuntimeException('The release archive could not be opened.');
        }
        try {
            $this->extract($archive, $stage, $manifest);
        } catch (Throwable $exception) {
            $archive->close();
            $this->remove($stage);
            throw $exception;
        }
        $archive->close();

        return $stage;
    }

    private function extract(ZipArchive $archive, string $stage, ReleaseManifest $manifest): void
    {
        if ($archive->numFiles > count($manifest->files) + 10_000) {
            throw new RuntimeException('The release archive contains too many entries.');
        }
        $expected = [];
        $releasePaths = array_fill_keys(array_column($manifest->files, 'path'), true);
        foreach ($manifest->files as $file) {
            $preserveAllowed = $this->paths->isProtected($file['path'])
                || (
                    $this->paths->mayPreserve($file['path'])
                    && isset($releasePaths[$file['path'] . '.dist'])
                );
            if (
                ($file['preserve'] && !$preserveAllowed)
                || (!$file['preserve'] && $this->paths->isProtected($file['path']))
            ) {
                throw new RuntimeException('A release file has an invalid preservation policy.');
            }
            $this->paths->destination($file['path'], $file['preserve']);
            $expected[$file['path']] = $file;
        }
        foreach ($manifest->delete as $path) {
            $this->paths->destination($path);
        }

        $seen = [];
        for ($index = 0; $index < $archive->numFiles; $index++) {
            $stat = $archive->statIndex($index, ZipArchive::FL_UNCHANGED);
            if (!is_array($stat) || !is_string($stat['name'] ?? null)) {
                throw new RuntimeException('The release archive contains an invalid entry.');
            }
            $name = $stat['name'];
            if (str_ends_with($name, '/')) {
                if ($this->isLink($archive, $index)) {
                    throw new RuntimeException('The release archive contains a symbolic link.');
                }
                $this->validateDirectoryEntry($name, $expected);
                continue;
            }
            if (!isset($expected[$name]) || isset($seen[strtolower($name)])) {
                throw new RuntimeException('The release archive contains an unexpected file.');
            }
            if (!$this->isRegularFile($archive, $index)) {
                throw new RuntimeException('The release archive contains a non-regular file.');
            }
            $metadata = $expected[$name];
            if (($stat['size'] ?? null) !== $metadata['size']) {
                throw new RuntimeException('A staged release file has an invalid size.');
            }
            $this->extractFile($archive, $name, $stage, $metadata);
            $seen[strtolower($name)] = true;
        }
        if (count($seen) !== count($expected)) {
            throw new RuntimeException('The release archive is missing a manifest file.');
        }
    }

    /** @param array<string, array{path: string, size: int, digest: string, preserve: bool}> $expected */
    private function validateDirectoryEntry(string $name, array $expected): void
    {
        $directory = rtrim($name, '/');
        if (
            $directory === ''
            || str_contains($directory, '\\')
            || str_contains($directory, "\0")
            || str_starts_with($directory, '/')
            || preg_match('#(?:^|/)\.\.?(/|$)#D', $directory) === 1
        ) {
            throw new RuntimeException('The release archive contains an invalid directory.');
        }
        foreach (array_keys($expected) as $path) {
            if (str_starts_with($path, $directory . '/')) {
                return;
            }
        }

        throw new RuntimeException('The release archive contains an unexpected directory.');
    }

    /** @param array{path: string, size: int, digest: string, preserve: bool} $metadata */
    private function extractFile(
        ZipArchive $archive,
        string $name,
        string $stage,
        array $metadata,
    ): void {
        $destination = $stage
            . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, $name);
        $directory = dirname($destination);
        if (
            (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory))
            || is_link($directory)
        ) {
            throw new RuntimeException('A release staging directory could not be created.');
        }
        $input = $archive->getStream($name);
        $output = fopen($destination, 'xb');
        if ($input === false || $output === false) {
            if (is_resource($input)) {
                fclose($input);
            }
            if (is_resource($output)) {
                fclose($output);
            }
            throw new RuntimeException('A release file could not be staged.');
        }
        $hash = hash_init('sha256');
        $written = 0;
        try {
            while (!feof($input)) {
                $chunk = fread($input, 1_048_576);
                if (!is_string($chunk)) {
                    throw new RuntimeException('A release file could not be read.');
                }
                if ($chunk === '') {
                    if (feof($input)) {
                        break;
                    }
                    throw new RuntimeException('A release file ended unexpectedly.');
                }
                $length = strlen($chunk);
                if ($written + $length > $metadata['size'] || fwrite($output, $chunk) !== $length) {
                    throw new RuntimeException('A release file could not be staged safely.');
                }
                hash_update($hash, $chunk);
                $written += $length;
            }
        } finally {
            fclose($input);
            fclose($output);
        }
        if (
            $written !== $metadata['size']
            || !hash_equals(substr($metadata['digest'], 7), hash_final($hash))
        ) {
            throw new RuntimeException('A staged release file failed integrity validation.');
        }
        @chmod($destination, 0600);
    }

    private function isLink(ZipArchive $archive, int $index): bool
    {
        $operationsSystem = 0;
        $attributes = 0;
        if (!$archive->getExternalAttributesIndex($index, $operationsSystem, $attributes)) {
            return false;
        }

        return $operationsSystem === ZipArchive::OPSYS_UNIX
            && (($attributes >> 16) & 0xF000) === 0xA000;
    }

    private function isRegularFile(ZipArchive $archive, int $index): bool
    {
        $operationsSystem = 0;
        $attributes = 0;
        if (!$archive->getExternalAttributesIndex($index, $operationsSystem, $attributes)) {
            return true;
        }
        if ($operationsSystem !== ZipArchive::OPSYS_UNIX) {
            return true;
        }
        $type = ($attributes >> 16) & 0xF000;

        return $type === 0 || $type === 0x8000;
    }

    private function ensureRoot(): void
    {
        if (
            (!is_dir($this->stagingRoot)
                && !mkdir($this->stagingRoot, 0700, true)
                && !is_dir($this->stagingRoot))
            || is_link($this->stagingRoot)
            || !is_writable($this->stagingRoot)
        ) {
            throw new RuntimeException('The release staging root is unavailable.');
        }
    }

    private function remove(string $directory): void
    {
        if (!is_dir($directory) || is_link($directory)) {
            return;
        }
        $entries = scandir($directory);
        if (!is_array($entries)) {
            return;
        }
        foreach ($entries as $entry) {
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
