<?php

namespace FusionGen\Packages;

use CodeIgniter\Cache\CacheInterface;
use CodeIgniter\Database\BaseConnection;
use RuntimeException;
use Throwable;

final class PackageInstallationRepository implements PackageInstallationReader
{
    private const CACHE_FORMAT_VERSION = 1;
    private const CACHE_KEY = 'package_installation_records_v1';
    private const CACHE_TTL = 86_400;

    /** @var array<string, array<string, array<string, mixed>>>|null */
    private ?array $records = null;

    public function __construct(
        private readonly BaseConnection $db,
        private readonly ?CacheInterface $cache = null,
        private readonly string $signingKey = '',
        private readonly int $validationSeconds = 0,
    ) {
    }

    public function markDiscovered(PackageType $type, string $slug, string $manifestHash): void
    {
        $existing = $this->recordsFor($type)[$slug] ?? null;
        if (
            $existing !== null
            && ($existing['state'] ?? null) !== PackageInstallationState::Orphaned->value
            && is_string($existing['manifest_hash'] ?? null)
            && hash_equals($existing['manifest_hash'], $manifestHash)
        ) {
            return;
        }

        $now = gmdate('Y-m-d H:i:s');
        $data = [
            'manifest_hash' => $manifestHash,
            'discovered_at' => $now,
            'updated_at' => $now,
        ];

        if ($existing === null) {
            $this->records = null;
            $this->db->table('fg_package_installations')->insert([
                'package_type' => $type->value,
                'package_slug' => $slug,
                'state' => PackageInstallationState::Discovered->value,
                'created_at' => $now,
            ] + $data);
            $this->invalidatePersistentCache();

            return;
        }

        if ($existing['state'] === PackageInstallationState::Orphaned->value) {
            $data['state'] = PackageInstallationState::Disabled->value;
            $data['orphaned_at'] = null;
        }

        $this->records = null;
        $this->db->table('fg_package_installations')->where('id', $existing['id'])->update($data);
        $this->invalidatePersistentCache();
    }

    public function changeState(PackageType $type, string $slug, PackageInstallationState $state): void
    {
        $this->records = null;
        $existing = $this->find($type, $slug);
        if ($existing === null) {
            throw new RuntimeException('Package must be discovered before its state can change.');
        }

        $now = gmdate('Y-m-d H:i:s');
        $data = ['state' => $state->value, 'updated_at' => $now];
        if ($state === PackageInstallationState::Enabled) {
            $data['enabled_at'] = $now;
            $data['disabled_at'] = null;
            $data['orphaned_at'] = null;
        } elseif ($state === PackageInstallationState::Disabled) {
            $data['disabled_at'] = $now;
            $data['orphaned_at'] = null;
        } elseif ($state === PackageInstallationState::Orphaned) {
            $data['orphaned_at'] = $now;
        }

        $this->db->table('fg_package_installations')->where('id', $existing['id'])->update($data);
        $this->invalidatePersistentCache();
    }

    /** @return array<string, array<string, mixed>> keyed by package slug */
    public function recordsFor(PackageType $type): array
    {
        if ($this->records === null) {
            $this->records = $this->loadRecords();
        }

        return $this->records[$type->value] ?? [];
    }

    /** @return array<string, mixed>|null */
    private function find(PackageType $type, string $slug): ?array
    {
        return $this->db->table('fg_package_installations')
            ->where('package_type', $type->value)
            ->where('package_slug', $slug)
            ->get()
            ->getRowArray();
    }

    /** @return array<string, array<string, array<string, mixed>>> */
    private function loadRecords(): array
    {
        $cached = $this->cachedRecords();
        if ($cached !== null && $cached['fresh']) {
            return $cached['records'];
        }

        try {
            $records = $this->normalizeRecords(
                $this->db->table('fg_package_installations')->get()->getResultArray(),
            );
        } catch (Throwable $exception) {
            if ($cached !== null) {
                log_message(
                    'warning',
                    'Package installation state could not be refreshed; signed cached state is used: {message}',
                    ['message' => $exception->getMessage()],
                );

                return $cached['records'];
            }

            throw $exception;
        }

        $this->saveRecords($records);

        return $records;
    }

    /**
     * @return array{
     *     records: array<string, array<string, array<string, mixed>>>,
     *     fresh: bool
     * }|null
     */
    private function cachedRecords(): ?array
    {
        if ($this->cache === null || strlen($this->signingKey) < 32) {
            return null;
        }

        try {
            $cached = $this->cache->get($this->cacheKey());
        } catch (Throwable $exception) {
            $this->reportCacheFailure('read', $exception);

            return null;
        }
        if (
            !is_array($cached)
            || ($cached['version'] ?? null) !== self::CACHE_FORMAT_VERSION
            || ($cached['database'] ?? null) !== $this->db->getDatabase()
            || !is_int($cached['validated_at'] ?? null)
            || $cached['validated_at'] <= 0
            || !is_array($cached['records'] ?? null)
            || !$this->authenticated($cached)
        ) {
            return null;
        }

        $records = $this->validatedRecords($cached['records']);
        if ($records === null) {
            return null;
        }

        $now = time();
        $validatedAt = $cached['validated_at'];

        return [
            'records' => $records,
            'fresh' => $this->validationSeconds > 0
                && $validatedAt >= ($now - $this->validationSeconds)
                && $validatedAt <= ($now + 60),
        ];
    }

    /**
     * @param list<array<string, mixed>> $rows
     * @return array<string, array<string, array<string, mixed>>>
     */
    private function normalizeRecords(array $rows): array
    {
        $records = [];
        $count = 0;
        foreach ($rows as $record) {
            $count++;
            $packageType = (string) ($record['package_type'] ?? '');
            $slug = (string) ($record['package_slug'] ?? '');
            $state = $record['state'] ?? null;
            if (
                $count > 4_096
                || !in_array($packageType, [PackageType::Module->value, PackageType::Theme->value], true)
                || preg_match('/^[a-z][a-z0-9_-]*$/D', $slug) !== 1
                || !is_string($state)
                || PackageInstallationState::tryFrom($state) === null
                || !$this->cacheSafeValue($record)
            ) {
                continue;
            }

            $records[$packageType][$slug] = $record;
        }

        return $records;
    }

    /**
     * @param array<string, mixed> $records
     * @return array<string, array<string, array<string, mixed>>>|null
     */
    private function validatedRecords(array $records): ?array
    {
        $validated = [];
        $count = 0;
        foreach ($records as $packageType => $packages) {
            if (
                !is_string($packageType)
                || !in_array($packageType, [PackageType::Module->value, PackageType::Theme->value], true)
                || !is_array($packages)
            ) {
                return null;
            }
            foreach ($packages as $slug => $record) {
                $count++;
                if (
                    $count > 4_096
                    || !is_string($slug)
                    || preg_match('/^[a-z][a-z0-9_-]*$/D', $slug) !== 1
                    || !is_array($record)
                    || ($record['package_type'] ?? null) !== $packageType
                    || ($record['package_slug'] ?? null) !== $slug
                    || !is_string($record['state'] ?? null)
                    || PackageInstallationState::tryFrom($record['state']) === null
                    || !$this->cacheSafeValue($record)
                ) {
                    return null;
                }

                $validated[$packageType][$slug] = $record;
            }
        }

        return $validated;
    }

    /** @param array<string, array<string, array<string, mixed>>> $records */
    private function saveRecords(array $records): void
    {
        if ($this->cache === null || strlen($this->signingKey) < 32) {
            return;
        }

        $payload = [
            'version' => self::CACHE_FORMAT_VERSION,
            'database' => $this->db->getDatabase(),
            'validated_at' => time(),
            'records' => $records,
        ];
        $payload['authentication'] = $this->authentication($payload);

        try {
            $this->cache->save($this->cacheKey(), $payload, self::CACHE_TTL);
        } catch (Throwable $exception) {
            $this->reportCacheFailure('write', $exception);
        }
    }

    private function invalidatePersistentCache(): void
    {
        if ($this->cache === null) {
            return;
        }

        try {
            $this->cache->delete($this->cacheKey());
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

    private function cacheKey(): string
    {
        return self::CACHE_KEY . '_' . substr(hash('sha256', $this->db->getDatabase()), 0, 16);
    }

    private function cacheSafeValue(mixed $value): bool
    {
        if ($value === null || is_scalar($value)) {
            return true;
        }
        if (!is_array($value)) {
            return false;
        }

        foreach ($value as $key => $item) {
            if ((!is_int($key) && !is_string($key)) || !$this->cacheSafeValue($item)) {
                return false;
            }
        }

        return true;
    }

    private function reportCacheFailure(string $operation, Throwable $exception): void
    {
        log_message('warning', 'Package installation cache {operation} failed: {message}', [
            'operation' => $operation,
            'message' => $exception->getMessage(),
        ]);
    }
}
