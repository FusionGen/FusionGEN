<?php

declare(strict_types=1);

namespace FusionGen\Updates;

use JsonException;
use RuntimeException;

/** Validated, code-owned metadata for the locally installed FusionGEN release. */
final readonly class InstalledRelease
{
    private const MAX_BYTES = 16_384;
    private const VERSION_PATTERN = '/^(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)(?:-[0-9A-Za-z.-]+)?$/';

    public function __construct(
        public string $version,
        public string $channel,
        public string $repository,
        public string $databaseMigration,
        public string $phpConstraint,
        public string $codeIgniterVersion,
        public string $branch = '',
    ) {
    }

    public static function fromFile(string $path): self
    {
        if (!is_file($path) || is_link($path) || !is_readable($path)) {
            throw new RuntimeException('FusionGEN release metadata is unavailable.');
        }
        $size = filesize($path);
        if (!is_int($size) || $size < 2 || $size > self::MAX_BYTES) {
            throw new RuntimeException('FusionGEN release metadata has an invalid size.');
        }
        $contents = file_get_contents($path);
        if (!is_string($contents)) {
            throw new RuntimeException('FusionGEN release metadata could not be read.');
        }
        try {
            $metadata = json_decode($contents, true, 8, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('FusionGEN release metadata is invalid.', 0, $exception);
        }
        if (!is_array($metadata)) {
            throw new RuntimeException('FusionGEN release metadata is invalid.');
        }

        $version = self::value($metadata, 'version', 64);
        $channel = self::value($metadata, 'channel', 16);
        $repository = self::value($metadata, 'repository', 160);
        $migration = self::value($metadata, 'databaseMigration', 64);
        $php = self::value($metadata, 'php', 32);
        $codeIgniter = self::value($metadata, 'codeIgniter', 64);
        $branch = self::value($metadata, 'branch', 128);
        if (
            ($metadata['schema'] ?? null) !== 1
            || ($metadata['product'] ?? null) !== 'FusionGEN'
            || preg_match(self::VERSION_PATTERN, $version) !== 1
            || $channel !== 'stable'
            || preg_match('/^[A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+$/', $repository) !== 1
            || preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}-[0-9]{6}$/', $migration) !== 1
            || preg_match('/^>=[0-9]+\.[0-9]+(?:\.[0-9]+)?$/', $php) !== 1
            || preg_match(self::VERSION_PATTERN, $codeIgniter) !== 1
            || (array_key_exists('branch', $metadata)
                && preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]{0,127}$/D', $branch) !== 1)
        ) {
            throw new RuntimeException('FusionGEN release metadata failed validation.');
        }

        return new self(
            $version,
            $channel,
            $repository,
            $migration,
            $php,
            $codeIgniter,
            $branch,
        );
    }

    public function releasesApiUrl(): string
    {
        [$owner, $repository] = explode('/', $this->repository, 2);

        return 'https://api.github.com/repos/'
            . rawurlencode($owner)
            . '/'
            . rawurlencode($repository)
            . '/releases?per_page=100';
    }

    public function sourceId(): string
    {
        return hash('sha256', $this->repository . ':' . $this->branch . ':' . $this->channel);
    }

    /** @param array<string, mixed> $metadata */
    private static function value(array $metadata, string $key, int $maximum): string
    {
        $value = $metadata[$key] ?? null;
        if (!is_string($value) || $value === '' || strlen($value) > $maximum) {
            return '';
        }

        return $value;
    }
}
