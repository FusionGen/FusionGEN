<?php

declare(strict_types=1);

use CodeIgniter\Cache\CacheInterface;
use FusionGen\Assets\AssetRegistry;
use FusionGen\Assets\AssetUrlGenerator;
use FusionGen\Assets\CdnUrlPolicy;
use FusionGen\Caching\FusionGenDataCache;
use FusionGen\Packages\PackageType;

require __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../app/FusionGen/Packages/PackageType.php';
require_once __DIR__ . '/../app/FusionGen/Assets/AssetRegistry.php';
require_once __DIR__ . '/../app/FusionGen/Assets/AssetUrlGenerator.php';
require_once __DIR__ . '/../app/FusionGen/Assets/CdnUrlPolicy.php';
require_once __DIR__ . '/../app/FusionGen/Caching/FusionGenDataCache.php';

final class DataCacheMemoryHandler implements CacheInterface
{
    /** @var array<string, mixed> */
    public array $values = [];

    public function initialize(): void
    {
    }

    public function get(string $key): mixed
    {
        return $this->values[$key] ?? null;
    }

    public function save(string $key, mixed $value, int $ttl = 60): bool
    {
        $this->values[$key] = $value;

        return true;
    }

    public function remember(string $key, int $ttl, \Closure $callback): mixed
    {
        if (!array_key_exists($key, $this->values)) {
            $this->values[$key] = $callback();
        }

        return $this->values[$key];
    }

    public function delete(string $key): bool
    {
        unset($this->values[$key]);

        return true;
    }

    public function deleteMatching(string $pattern): int
    {
        return 0;
    }

    public function increment(string $key, int $offset = 1): bool|int
    {
        $this->values[$key] = (int) ($this->values[$key] ?? 0) + $offset;

        return $this->values[$key];
    }

    public function decrement(string $key, int $offset = 1): bool|int
    {
        return $this->increment($key, -$offset);
    }

    public function clean(): bool
    {
        $this->values = [];

        return true;
    }

    public function getCacheInfo(): array|false|object|null
    {
        return $this->values;
    }

    public function getMetaData(string $key): ?array
    {
        return array_key_exists($key, $this->values) ? ['expire' => null] : null;
    }

    public function isSupported(): bool
    {
        return true;
    }
}

final class DataCacheAssetRegistry implements AssetRegistry
{
    public function recordsFor(PackageType $type, string $slug): array
    {
        return [
            'css/site.css' => [
                'public_path' => 'assets/themes/default/css/site.css',
                'version' => 'abc123',
                'status' => 'published',
            ],
        ];
    }

    public function upsert(PackageType $type, string $slug, array $record): void
    {
    }

    public function delete(PackageType $type, string $slug, string $sourcePath): void
    {
    }
}

function dataCacheAssert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$handler = new DataCacheMemoryHandler();
$handler->save('operational_scheduler_lock', 'preserved', 0);
$enabled = new FusionGenDataCache($handler, true);
dataCacheAssert($enabled->save('realm/status', 'online', 60), 'Enabled data cache did not save data.');
dataCacheAssert($enabled->get('realm/status') === 'online', 'Enabled data cache did not return data.');

$disabled = new FusionGenDataCache($handler, false);
dataCacheAssert($disabled->get('realm/status') === null, 'Disabled data cache returned persisted data.');
dataCacheAssert(
    $disabled->remember('fresh', 60, static fn (): string => 'database') === 'database',
    'Disabled data cache must execute cache-miss callbacks.',
);
$disabled->save('ignored', 'value', 60);
dataCacheAssert(!in_array('value', $handler->values, true), 'Disabled data cache wrote a data value.');

$enabled->clean();
dataCacheAssert($enabled->get('realm/status') === null, 'Namespace rotation did not invalidate data.');
dataCacheAssert(
    $handler->get('operational_scheduler_lock') === 'preserved',
    'Data cache invalidation removed operational state.',
);

dataCacheAssert(
    CdnUrlPolicy::normalize('https://CDN.Example.com/static/') === 'https://cdn.example.com/static',
    'Secure CDN URL was not normalized.',
);
foreach ([
    'http://cdn.example.com',
    'https://127.0.0.1',
    'https://localhost',
    'https://user:secret@cdn.example.com',
    'https://cdn.example.com/assets?key=value',
    'https://cdn.example.com/assets#fragment',
    'https://cdn.example.com/%2e%2e/private',
    'https://cdn.example.com/%ZZ',
    'https://cdn.example.com:8443',
] as $invalid) {
    dataCacheAssert(CdnUrlPolicy::normalize($invalid) === null, 'Unsafe CDN URL was accepted: ' . $invalid);
}

$generator = new AssetUrlGenerator(new DataCacheAssetRegistry(), 'https://cdn.example.com/static');
dataCacheAssert(
    $generator->theme('default', 'css/site.css')
        === 'https://cdn.example.com/static/assets/themes/default/css/site.css?v=abc123',
    'CDN origin was not limited to a published versioned registry asset.',
);

$services = (string) file_get_contents(__DIR__ . '/../app/Config/Services.php');
foreach ([
    'function fusionDataCache(',
    '$site->cdnEnabled ? $site->cdnUrl : config(App::class)->baseURL',
    'new FusionGenDataCache(',
] as $expected) {
    dataCacheAssert(str_contains($services, $expected), 'Runtime cache/CDN wiring is missing: ' . $expected);
}

$settings = (string) file_get_contents(__DIR__ . '/../modules/admin/Controllers/SettingsAdminController.php');
foreach (['secureCdnUrl', 'required_if[cdn_enabled,1]', 'service(\'fusionDataCache\')->clean()'] as $expected) {
    dataCacheAssert(str_contains($settings, $expected), 'Admin cache/CDN validation is missing: ' . $expected);
}

$cacheConfiguration = (string) file_get_contents(__DIR__ . '/../app/Config/Cache.php');
$distributedSite = require __DIR__ . '/../app/Config/fusion.php.dist';
$cachedReaders = '';
foreach ([
    '/app/FusionGen/Themes/ThemeNavigationRepository.php',
    '/app/FusionGen/Themes/ThemeSliderRepository.php',
    '/app/FusionGen/Sideboxes/SideboxRepository.php',
    '/modules/ucp/Infrastructure/UcpNavigationRepository.php',
    '/app/FusionGen/Realms/RealmRegistry.php',
] as $file) {
    $cachedReaders .= (string) file_get_contents(__DIR__ . '/..' . $file);
}
$contentRepository = (string) file_get_contents(
    __DIR__ . '/../modules/admin/Infrastructure/AdminContentRepository.php',
);
$assetRegistryRepository = (string) file_get_contents(
    __DIR__ . '/../app/FusionGen/Assets/AssetRegistryRepository.php',
);
$themeDiscovery = (string) file_get_contents(
    __DIR__ . '/../app/FusionGen/Themes/ThemeDiscovery.php',
);
dataCacheAssert(
    str_contains($cacheConfiguration, "public string \$handler = 'file'")
        && str_contains($cacheConfiguration, "WRITEPATH . 'cache/'")
        && ($distributedSite['cache_enabled'] ?? null) === true,
    'Fresh installations must enable the writable CI4 file data cache.',
);
foreach ([
    'theme_navigation_rows',
    'theme_slider_rows',
    'sidebox_placement_rows',
    'ucp_navigation_rows',
    'realm_descriptor_rows',
] as $key) {
    dataCacheAssert(
        str_contains($cachedReaders, $key),
        'A common read model is not file-cached: ' . $key,
    );
    if (!in_array($key, ['ucp_navigation_rows', 'realm_descriptor_rows'], true)) {
        dataCacheAssert(
            str_contains($contentRepository, $key),
            'ACP content changes do not invalidate cache key: ' . $key,
        );
    }
}
foreach (['private ?array $fullRecords = null', '$this->fullRecords !== null', '$this->subsetRecords'] as $expected) {
    dataCacheAssert(
        str_contains($assetRegistryRepository, $expected),
        'Asset registry request caching is incomplete: ' . $expected,
    );
}
foreach (['private ?array $themes = null', '$this->themes !== null', 'return $this->themes = $themes'] as $expected) {
    dataCacheAssert(
        str_contains($themeDiscovery, $expected),
        'Theme discovery request caching is incomplete: ' . $expected,
    );
}

foreach (['en', 'de', 'fr', 'es', 'ro'] as $locale) {
    $adminLanguage = (string) file_get_contents(__DIR__ . '/../modules/admin/Language/' . $locale . '/Admin.php');
    $validationLanguage = (string) file_get_contents(
        __DIR__ . '/../app/Language/' . $locale . '/FusionGenValidation.php',
    );
    dataCacheAssert(
        str_contains($adminLanguage, '$lang[\'cacheScopeHelp\']')
        && str_contains($adminLanguage, '$lang[\'cdnScopeHelp\']')
        && str_contains($validationLanguage, '$lang[\'secureCdnUrl\']'),
        'Cache/CDN language coverage is incomplete for ' . $locale . '.',
    );
}

echo 'FusionGEN data cache and CDN contract passed.' . PHP_EOL;
