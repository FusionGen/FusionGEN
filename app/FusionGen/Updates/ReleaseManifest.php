<?php

declare(strict_types=1);

namespace FusionGen\Updates;

use JsonException;
use RuntimeException;

/** Immutable, strictly validated description of one signed release package. */
final readonly class ReleaseManifest
{
    private const MAX_BYTES = 1_048_576;
    private const MAX_FILES = 50_000;
    private const MAX_EXTRACTED_BYTES = 2_147_483_648;
    private const VERSION_PATTERN = '/^(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)$/D';
    private const DIGEST_PATTERN = '/^sha256:[a-f0-9]{64}$/D';
    private const MIGRATION_PATTERN = '/^[0-9]{4}-[0-9]{2}-[0-9]{2}-[0-9]{6}$/D';

    /**
     * @param list<array{path: string, size: int, digest: string, preserve: bool}> $files
     * @param list<string> $delete
     */
    private function __construct(
        public string $version,
        public string $databaseMigration,
        public string $packageName,
        public int $packageSize,
        public string $packageDigest,
        public array $files,
        public array $delete,
    ) {
    }

    public static function fromJson(string $json, string $expectedVersion): self
    {
        if ($json === '' || strlen($json) > self::MAX_BYTES) {
            throw new RuntimeException('The signed release manifest has an invalid size.');
        }
        try {
            $manifest = json_decode($json, true, 16, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('The signed release manifest is invalid.', 0, $exception);
        }
        if (!is_array($manifest) || array_is_list($manifest)) {
            throw new RuntimeException('The signed release manifest is invalid.');
        }

        $version = self::text($manifest, 'version', 64);
        $migration = self::text($manifest, 'databaseMigration', 64);
        $package = $manifest['package'] ?? null;
        if (
            ($manifest['schema'] ?? null) !== 1
            || ($manifest['product'] ?? null) !== 'FusionGEN'
            || preg_match(self::VERSION_PATTERN, $version) !== 1
            || !hash_equals($expectedVersion, $version)
            || preg_match(self::MIGRATION_PATTERN, $migration) !== 1
            || !is_array($package)
            || array_is_list($package)
        ) {
            throw new RuntimeException('The signed release manifest does not match the release.');
        }

        $packageName = self::text($package, 'name', 191);
        $packageDigest = self::text($package, 'digest', 71);
        $packageSize = filter_var($package['size'] ?? null, FILTER_VALIDATE_INT);
        if (
            $packageName !== 'fusiongen-' . $version . '.zip'
            || preg_match(self::DIGEST_PATTERN, $packageDigest) !== 1
            || !is_int($packageSize)
            || $packageSize < 1
            || $packageSize > 536_870_912
        ) {
            throw new RuntimeException('The signed release package metadata is invalid.');
        }

        $files = self::files($manifest['files'] ?? null);
        $delete = self::deletePaths($manifest['delete'] ?? []);
        $filePaths = array_column($files, 'path');
        $fileKeys = array_fill_keys(array_map('strtolower', $filePaths), true);
        foreach ($delete as $path) {
            if (isset($fileKeys[strtolower($path)])) {
                throw new RuntimeException('A release path cannot be replaced and deleted.');
            }
        }
        if (!in_array('fusiongen.json', $filePaths, true)) {
            throw new RuntimeException('The release does not contain FusionGEN version metadata.');
        }

        return new self(
            $version,
            $migration,
            $packageName,
            $packageSize,
            $packageDigest,
            $files,
            $delete,
        );
    }

    /** @return list<array{path: string, size: int, digest: string, preserve: bool}> */
    private static function files(mixed $entries): array
    {
        if (!is_array($entries) || !array_is_list($entries) || count($entries) > self::MAX_FILES) {
            throw new RuntimeException('The signed release file list is invalid.');
        }
        $files = [];
        $seen = [];
        $totalSize = 0;
        foreach ($entries as $entry) {
            if (!is_array($entry) || array_is_list($entry)) {
                throw new RuntimeException('The signed release file list is invalid.');
            }
            $path = self::path($entry['path'] ?? null);
            $digest = is_string($entry['digest'] ?? null) ? $entry['digest'] : '';
            $size = filter_var($entry['size'] ?? null, FILTER_VALIDATE_INT);
            $preserve = $entry['preserve'] ?? null;
            $key = strtolower($path);
            if (
                $path === ''
                || isset($seen[$key])
                || preg_match(self::DIGEST_PATTERN, $digest) !== 1
                || !is_int($size)
                || $size < 0
                || $size > 268_435_456
                || !is_bool($preserve)
            ) {
                throw new RuntimeException('The signed release contains an invalid file.');
            }
            $seen[$key] = true;
            $totalSize += $size;
            if ($totalSize > self::MAX_EXTRACTED_BYTES) {
                throw new RuntimeException('The signed release expands beyond the allowed size.');
            }
            $files[] = compact('path', 'size', 'digest', 'preserve');
        }
        if ($files === []) {
            throw new RuntimeException('The signed release contains no files.');
        }

        return $files;
    }

    /** @return list<string> */
    private static function deletePaths(mixed $entries): array
    {
        if (!is_array($entries) || !array_is_list($entries) || count($entries) > self::MAX_FILES) {
            throw new RuntimeException('The signed release deletion list is invalid.');
        }
        $paths = [];
        $seen = [];
        foreach ($entries as $entry) {
            $path = self::path($entry);
            $key = strtolower($path);
            if ($path === '' || isset($seen[$key])) {
                throw new RuntimeException('The signed release deletion list is invalid.');
            }
            $seen[$key] = true;
            $paths[] = $path;
        }

        return $paths;
    }

    private static function path(mixed $value): string
    {
        if (
            !is_string($value)
            || $value === ''
            || strlen($value) > 512
            || preg_match('//u', $value) !== 1
            || str_contains($value, '\\')
            || str_contains($value, "\0")
            || str_starts_with($value, '/')
            || preg_match('#(?:^|/)\.\.?(/|$)#D', $value) === 1
            || preg_match('#^[A-Za-z]:#D', $value) === 1
            || preg_match('#//+#D', $value) === 1
            || preg_match('/[\x00-\x1F\x7F]/D', $value) === 1
            || preg_match('/[<>:"|?*]/uD', $value) === 1
        ) {
            return '';
        }

        foreach (explode('/', $value) as $segment) {
            $basename = strtoupper((string) strstr($segment, '.', true));
            if ($basename === '') {
                $basename = strtoupper($segment);
            }
            if (
                str_ends_with($segment, '.')
                || str_ends_with($segment, ' ')
                || preg_match('/^(?:CON|PRN|AUX|NUL|COM[1-9]|LPT[1-9])$/D', $basename) === 1
            ) {
                return '';
            }
        }

        return $value;
    }

    /** @param array<string, mixed> $source */
    private static function text(array $source, string $key, int $maximum): string
    {
        $value = $source[$key] ?? null;

        return is_string($value) && $value !== '' && strlen($value) <= $maximum
            ? $value
            : '';
    }
}
