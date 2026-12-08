<?php

namespace FusionGen\Assets;

use CodeIgniter\Cache\CacheInterface;
use CodeIgniter\Database\BaseConnection;
use FusionGen\Packages\PackageType;
use Throwable;

final class AssetRegistryRepository implements AssetSubsetRegistry
{
    private const CACHE_VERSION = 1;
    private const CACHE_TTL = 86_400;
    private const MAX_CACHED_PATHS = 256;

    /** @var array<string, array<string, array<string, mixed>>>|null */
    private ?array $fullRecords = null;

    /** @var array<string, array<string, array<string, mixed>>> */
    private array $subsetRecords = [];

    public function __construct(
        private readonly BaseConnection $db,
        private readonly ?CacheInterface $cache = null,
        private readonly string $signingKey = '',
        private readonly int $validationSeconds = 0,
        private readonly string $installationRoot = '',
    ) {
    }

    /**
     * Used by asset synchronization, which needs every source path in one package.
     *
     * @return array<string, array<string, mixed>> keyed by source path
     */
    public function recordsFor(PackageType $type, string $slug): array
    {
        if ($this->fullRecords === null) {
            $this->fullRecords = [];
            foreach ($this->db->table('fg_asset_registry')->get()->getResultArray() as $row) {
                $key = (string) $row['package_type'] . ':' . (string) $row['package_slug'];
                $this->fullRecords[$key][(string) $row['source_path']] = $row;
            }
        }

        return $this->fullRecords[$this->packageKey($type, $slug)] ?? [];
    }

    /**
     * Used by page rendering, which normally needs only a few published assets.
     *
     * @param list<string> $sourcePaths
     * @return array<string, array<string, mixed>> keyed by source path
     */
    public function recordsForPaths(PackageType $type, string $slug, array $sourcePaths): array
    {
        $paths = array_values(array_unique($sourcePaths));
        if ($paths === []) {
            return [];
        }

        if (count($paths) > self::MAX_CACHED_PATHS) {
            return array_intersect_key($this->recordsFor($type, $slug), array_flip($paths));
        }

        if ($this->fullRecords !== null) {
            return array_intersect_key(
                $this->fullRecords[$this->packageKey($type, $slug)] ?? [],
                array_flip($paths),
            );
        }

        sort($paths, SORT_STRING);
        $cacheKey = $this->cacheKey($type, $slug, $paths);
        if (array_key_exists($cacheKey, $this->subsetRecords)) {
            return $this->subsetRecords[$cacheKey];
        }

        $cached = $this->cachedRows($type, $slug, $paths, $cacheKey);
        if ($cached !== null && $cached['fresh']) {
            return $this->subsetRecords[$cacheKey] = $this->indexRows($cached['rows']);
        }

        try {
            $rows = $this->db->table('fg_asset_registry')
                ->where('package_type', $type->value)
                ->where('package_slug', $slug)
                ->whereIn('source_path', $paths)
                ->get()
                ->getResultArray();
        } catch (Throwable $exception) {
            if ($cached === null) {
                throw $exception;
            }

            log_message('warning', 'Asset registry refresh failed; signed cached data is used: {message}', [
                'message' => $exception->getMessage(),
            ]);

            return $this->subsetRecords[$cacheKey] = $this->indexRows($cached['rows']);
        }

        $allowedPaths = array_fill_keys($paths, true);
        $rows = array_values(array_filter(
            $rows,
            static fn (array $row): bool => ($row['package_type'] ?? null) === $type->value
                && ($row['package_slug'] ?? null) === $slug
                && isset($allowedPaths[$row['source_path'] ?? '']),
        ));
        $this->saveRows($type, $slug, $paths, $rows, $cacheKey);

        return $this->subsetRecords[$cacheKey] = $this->indexRows($rows);
    }

    /** @param array<string, scalar> $record */
    public function upsert(PackageType $type, string $slug, array $record): void
    {
        $now = gmdate('Y-m-d H:i:s');
        $identity = [
            'package_type' => $type->value,
            'package_slug' => $slug,
            'source_path' => $record['source_path'],
        ];
        $builder = $this->db->table('fg_asset_registry');
        $existing = $builder->where($identity)->get()->getRowArray();
        $data = $identity + $record + ['updated_at' => $now];

        if ($existing === null) {
            $builder->insert($data + ['created_at' => $now]);
        } else {
            $builder->where('id', $existing['id'])->update($data);
        }

        $this->invalidatePackage($type, $slug);
    }

    public function delete(PackageType $type, string $slug, string $sourcePath): void
    {
        $this->db->table('fg_asset_registry')
            ->where('package_type', $type->value)
            ->where('package_slug', $slug)
            ->where('source_path', $sourcePath)
            ->delete();

        $this->invalidatePackage($type, $slug);
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return array<string, array<string, mixed>>
     */
    private function indexRows(array $rows): array
    {
        $records = [];
        foreach ($rows as $row) {
            $records[(string) $row['source_path']] = $row;
        }

        return $records;
    }

    /**
     * @param list<string> $paths
     * @return array{rows: list<array<string, mixed>>, fresh: bool}|null
     */
    private function cachedRows(PackageType $type, string $slug, array $paths, string $cacheKey): ?array
    {
        if (!$this->canCache()) {
            return null;
        }

        try {
            $cached = $this->cache->get($cacheKey);
        } catch (Throwable $exception) {
            $this->reportCacheFailure('read', $exception);

            return null;
        }

        if (
            !is_array($cached)
            || ($cached['version'] ?? null) !== self::CACHE_VERSION
            || ($cached['database'] ?? null) !== $this->db->getDatabase()
            || ($cached['root'] ?? null) !== $this->installationRoot
            || ($cached['type'] ?? null) !== $type->value
            || ($cached['slug'] ?? null) !== $slug
            || ($cached['paths_hash'] ?? null) !== $this->pathsHash($paths)
            || !is_int($cached['validated_at'] ?? null)
            || $cached['validated_at'] <= 0
            || !is_array($cached['rows'] ?? null)
            || !$this->authenticated($cached)
            || !$this->validRows($cached['rows'], $type, $slug, $paths)
        ) {
            return null;
        }

        $validatedAt = $cached['validated_at'];
        $now = time();

        return [
            'rows' => $cached['rows'],
            'fresh' => $this->validationSeconds > 0
                && $validatedAt >= ($now - $this->validationSeconds)
                && $validatedAt <= ($now + 60),
        ];
    }

    /**
     * @param list<string> $paths
     * @param list<array<string, mixed>> $rows
     */
    private function saveRows(
        PackageType $type,
        string $slug,
        array $paths,
        array $rows,
        string $cacheKey,
    ): void {
        if (!$this->canCache() || !$this->validRows($rows, $type, $slug, $paths)) {
            return;
        }

        $payload = [
            'version' => self::CACHE_VERSION,
            'database' => $this->db->getDatabase(),
            'root' => $this->installationRoot,
            'type' => $type->value,
            'slug' => $slug,
            'paths_hash' => $this->pathsHash($paths),
            'validated_at' => time(),
            'rows' => $rows,
        ];
        $payload['authentication'] = $this->authentication($payload);

        try {
            $this->cache->save($cacheKey, $payload, self::CACHE_TTL);
        } catch (Throwable $exception) {
            $this->reportCacheFailure('write', $exception);
        }
    }

    private function invalidatePackage(PackageType $type, string $slug): void
    {
        $this->fullRecords = null;
        $this->subsetRecords = [];
        if (!$this->canCache()) {
            return;
        }

        try {
            $this->cache->deleteMatching($this->cachePrefix($type, $slug) . '*');
        } catch (Throwable $exception) {
            $this->reportCacheFailure('delete', $exception);
        }
    }

    /** @param array<string, mixed> $cached */
    private function authenticated(array $cached): bool
    {
        $authentication = $cached['authentication'] ?? null;
        if (!is_string($authentication) || preg_match('/^[a-f0-9]{64}$/D', $authentication) !== 1) {
            return false;
        }

        unset($cached['authentication']);

        return hash_equals($this->authentication($cached), $authentication);
    }

    /** @param array<string, mixed> $payload */
    private function authentication(array $payload): string
    {
        return hash_hmac('sha256', serialize($payload), $this->signingKey);
    }

    /**
     * @param array<mixed> $rows
     * @param list<string> $paths
     */
    private function validRows(array $rows, PackageType $type, string $slug, array $paths): bool
    {
        if (!array_is_list($rows) || count($rows) > count($paths)) {
            return false;
        }

        $allowedPaths = array_fill_keys($paths, true);
        foreach ($rows as $row) {
            if (
                !is_array($row)
                || ($row['package_type'] ?? null) !== $type->value
                || ($row['package_slug'] ?? null) !== $slug
                || !is_string($row['source_path'] ?? null)
                || !isset($allowedPaths[$row['source_path']])
                || !is_string($row['public_path'] ?? null)
                || !is_string($row['version'] ?? null)
                || !is_string($row['status'] ?? null)
            ) {
                return false;
            }
            foreach ($row as $value) {
                if ($value !== null && !is_scalar($value)) {
                    return false;
                }
            }
        }

        return true;
    }

    private function canCache(): bool
    {
        return $this->cache !== null && strlen($this->signingKey) >= 32;
    }

    private function packageKey(PackageType $type, string $slug): string
    {
        return $type->value . ':' . $slug;
    }

    /** @param list<string> $paths */
    private function pathsHash(array $paths): string
    {
        return hash('sha256', implode("\0", $paths));
    }

    private function cachePrefix(PackageType $type, string $slug): string
    {
        $scope = $this->installationRoot
            . "\0" . $this->db->getDatabase()
            . "\0" . $type->value
            . "\0" . $slug;

        return 'asset_registry_subset_v1_' . substr(hash('sha256', $scope), 0, 16) . '_';
    }

    /** @param list<string> $paths */
    private function cacheKey(PackageType $type, string $slug, array $paths): string
    {
        return $this->cachePrefix($type, $slug) . substr($this->pathsHash($paths), 0, 16);
    }

    private function reportCacheFailure(string $operation, Throwable $exception): void
    {
        log_message('warning', 'Asset registry cache {operation} failed: {message}', [
            'operation' => $operation,
            'message' => $exception->getMessage(),
        ]);
    }
}
