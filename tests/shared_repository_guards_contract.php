<?php

declare(strict_types=1);

// Isolated persistence doubles: no CI boot, live database or application cache.
namespace CodeIgniter\Cache {
    interface CacheInterface {}
}
namespace CodeIgniter\Database {
    class BaseConnection
    {
        public int $reads = 0;
        public function table(string $table): BaseBuilder { return new BaseBuilder($this); }
        public function fieldExists(string $field, string $table): bool { return false; }
    }
    class BaseBuilder
    {
        public function __construct(private BaseConnection $database) {}
        public function __call(string $method, array $arguments): self { return $this; }
        public function get(): self { $this->database->reads++; return $this; }
        public function getResultArray(): array { return []; }
        public function getRowArray(): ?array { return null; }
        public function countAllResults(): int { return 0; }
        public function update(array $data): never { throw new \RuntimeException('Unexpected write for missing row.'); }
        public function delete(): never { throw new \RuntimeException('Unexpected deletion for missing row.'); }
    }
}
namespace {
    final class GuardCache implements \CodeIgniter\Cache\CacheInterface
    {
        public int $saves = 0;
        public function get(string $key): mixed { return false; }
        public function save(string $key, mixed $value, int $ttl): bool { $this->saves++; return true; }
        public function delete(string $key): bool { return true; }
    }
    function service(string $name): object {
        return new class { public function getLocale(): string { return 'en'; } };
    }
    require __DIR__ . '/../modules/changelog/Infrastructure/ChangelogRepository.php';
    require __DIR__ . '/../modules/store/Infrastructure/StoreCatalogRepository.php';
    $database = new \CodeIgniter\Database\BaseConnection();
    $cache = new GuardCache();
    $changelog = new \Modules\Changelog\Infrastructure\ChangelogRepository($database, $cache);
    foreach ([
        fn () => $changelog->updateCategory(999, ['en' => 'Missing']),
        fn () => $changelog->deleteCategory(999),
        fn () => $changelog->updateChange(999, 999, ['en' => 'Missing']),
        fn () => $changelog->deleteChange(999),
    ] as $mutation) {
        if ($mutation() !== false) throw new \RuntimeException('Missing changelog rows must not report mutation success.');
    }
    $cache = new GuardCache();
    $store = new \Modules\Store\Infrastructure\StoreCatalogRepository($database, $cache);
    $before = $database->reads;
    if ($store->catalogue(300) !== [] || $store->catalogue(300) !== []
        || $database->reads !== $before + 2 || $cache->saves !== 0) {
        throw new \RuntimeException('An empty store catalogue must be queried again, not cached.');
    }
    echo "Shared repository guards passed: missing changelog rows and empty store catalogue.\n";
}
