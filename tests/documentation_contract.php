<?php

declare(strict_types=1);

$root = __DIR__ . '/..';
$installation = (string) file_get_contents(
    $root . '/docs/installation/installation.md',
);
$readme = (string) file_get_contents($root . '/README.md');
$metadata = json_decode((string) file_get_contents($root . '/fusiongen.json'), true, 512, JSON_THROW_ON_ERROR);
if (!str_contains($readme, '`' . $metadata['version'] . '`')) {
    throw new RuntimeException('README release metadata must match fusiongen.json.');
}
$inventory = (string) file_get_contents($root . '/docs/migration/02-module-inventory.md');
preg_match_all('/^\| `([a-z][a-z0-9_]*)` \|/m', $inventory, $inventoryMatches);
$documentedModules = $inventoryMatches[1];
$bundledModules = array_map(
    static fn (string $path): string => basename(dirname($path)),
    glob($root . '/modules/*/manifest.json') ?: [],
);
sort($documentedModules);
sort($bundledModules);
if ($documentedModules !== $bundledModules
    || !str_contains($inventory, 'contains ' . count($bundledModules) . ' native CI4 module packages')) {
    throw new RuntimeException('The module inventory must describe exactly the bundled native packages.');
}
$composer = json_decode((string) file_get_contents($root . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);
$officialRepository = 'https://github.com/FusionGen/FusionGEN';
$cloneCommand = 'git clone --branch fgen_v3 --single-branch ' . $officialRepository . '.git fusiongen';
if (!str_contains($readme, $cloneCommand) || !str_contains($installation, $cloneCommand)
    || ($composer['support']['source'] ?? '') !== $officialRepository
    || ($composer['support']['issues'] ?? '') !== $officialRepository . '/issues') {
    throw new RuntimeException('Installation and package metadata must use the official v3 repository and branch.');
}
foreach ([
    '# Installation on Windows and Linux',
    '## 5. Windows development setup',
    '### Apache on Windows',
    '### IIS',
    '## 6. Linux installation',
    '### Apache on Linux',
    '### Nginx with PHP-FPM',
    'writable/install/installed.lock',
    'public/assets/modules/',
    'public/assets/themes/',
    'app/Config/connections.php',
] as $expected) {
    if (!str_contains($installation, $expected)) {
        throw new RuntimeException(
            'The installation guide is missing ' . $expected . '.',
        );
    }
}
foreach (['chmod -R 777', 'DocumentRoot /var/www/fusiongen/public'] as $expected) {
    if ($expected === 'chmod -R 777') {
        if (!str_contains($installation, 'Never run `chmod -R 777`.')) {
            throw new RuntimeException('The Linux guide must reject world-writable installation permissions.');
        }

        continue;
    }
    if (!str_contains($installation, $expected)) {
        throw new RuntimeException('The web-server guide must use public/ as its document root.');
    }
}

$moduleGuide = (string) file_get_contents(
    $root . '/docs/development/module-development.md',
);
if (
    !str_contains($moduleGuide, '`Config/Routes.php` is not required in every module')
    || !str_contains($moduleGuide, 'implement `AutoRouteController` and omit')
) {
    throw new RuntimeException('The module guide must explain that route providers are optional.');
}

$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator(
        $root . '/docs',
        FilesystemIterator::SKIP_DOTS,
    ),
);
foreach ($iterator as $file) {
    if (!$file->isFile() || strtolower($file->getExtension()) !== 'md') {
        continue;
    }
    $source = (string) file_get_contents($file->getPathname());
    preg_match_all('/(?<!!)\[[^\]\r\n]*\]\(([^\s)]+)(?:\s+"[^"]*")?\)/', $source, $links);
    foreach ($links[1] as $link) {
        if (preg_match('/^(?:[a-z][a-z0-9+.-]*:|\/\/|#)/i', $link)) {
            continue;
        }
        $relativePath = rawurldecode(explode('?', explode('#', $link, 2)[0], 2)[0]);
        $target = dirname($file->getPathname()) . '/' . $relativePath;
        if (!file_exists($target)) {
            throw new RuntimeException('Broken documentation link in ' . $file->getPathname() . ': ' . $link);
        }
    }
    $contents = strtolower($source);
    if (str_contains($contents, '/marketplace/') || str_contains($contents, 'license_key') || str_contains($contents, 'licensing server')) {
        throw new RuntimeException(
            'Marketplace or licensing documentation remains in ' . $file->getPathname() . '.',
        );
    }
}

echo "Documentation contract passed.\n";
