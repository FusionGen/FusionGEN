<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$release = json_decode(file_get_contents($root . '/fusiongen.json'), true, 32, JSON_THROW_ON_ERROR);
$lock = json_decode(file_get_contents($root . '/composer.lock'), true, 512, JSON_THROW_ON_ERROR);
$framework = array_values(array_filter($lock['packages'], static fn ($p) => $p['name'] === 'codeigniter4/framework'))[0];
$migrations = glob($root . '/app/Database/Migrations/*.php');
sort($migrations);
$latest = substr(basename(end($migrations)), 0, 17);
if (!preg_match('/^\d+\.\d+\.\d+$/D', $release['version'])
    || $release['channel'] !== 'stable'
    || $release['databaseMigration'] !== $latest
    || $release['codeIgniter'] !== ltrim($framework['version'], 'v')
    || version_compare($release['codeIgniter'], '4.7.6', '<')) {
    throw new RuntimeException('Stable metadata must match the newest migration and installed secure framework.');
}
echo "Release metadata contract passed.\n";
