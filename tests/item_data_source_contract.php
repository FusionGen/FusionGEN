<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$migration = (string) file_get_contents($root . '/app/Database/Migrations/2026-08-11-000009_CreateItemDataCache.php');
$reader = (string) file_get_contents($root . '/app/FusionGen/Realms/RealmItemTemplateReader.php');
$realms = (string) file_get_contents($root . '/app/FusionGen/Realms/RealmRegistry.php');
$repository = (string) file_get_contents($root . '/app/FusionGen/Wow/CmsItemTemplateRepository.php');
$client = (string) file_get_contents($root . '/app/FusionGen/Wow/WowheadItemDataClient.php');
$site = (string) file_get_contents($root . '/app/Config/Site.php');

foreach ([
    'expansion',
    'item_template',
    'htmlTooltip',
    '\'ENGINE\' => \'InnoDB\'',
    '\'COLLATE\' => \'utf8mb4_unicode_ci\'',
] as $expected) {
    if (!str_contains($migration, $expected)) {
        throw new RuntimeException('Item-data migration is incomplete: ' . $expected);
    }
}
foreach ([
    'expansion > 4',
    'modernItem',
    'worldItem',
    'cmsItems->find',
    'remoteItems->fetch',
    'private array $memory = [];',
    '$realm->cacheIdentity()',
] as $expected) {
    if (!str_contains($reader, $expected)) {
        throw new RuntimeException('Realm item source selection is incomplete: ' . $expected);
    }
}
foreach ([
    "->table('item_template')->replace",
    "->table('item_icons')",
    'private array $items = [];',
    'private array $icons = [];',
    '4_294_967_295',
] as $expected) {
    if (!str_contains($repository, $expected)) {
        throw new RuntimeException('CMS item repository contract is incomplete: ' . $expected);
    }
}
foreach ([
    'www.wowhead.com',
    '\'verify\' => true',
    'LIBXML_NONET',
    'LIBXML_NOCDATA',
    '2_000_000',
    'strip_tags',
    'ALLOWED_PATHS',
    'items_api_rate_',
    'increment($key)',
] as $expected) {
    if (!str_contains($client, $expected)) {
        throw new RuntimeException('Secure item API contract is incomplete: ' . $expected);
    }
}
if (str_contains($client, '\'verify\' => false') || !str_contains($site, 'itemDataApi')) {
    throw new RuntimeException('Item API TLS or configuration contract is unsafe.');
}
if (!str_contains($realms, "table('realms')") || !str_contains($realms, "select('*')")) {
    throw new RuntimeException('Realm expansion must be loaded from the realms table.');
}

echo 'Item data source contract passed.' . PHP_EOL;
