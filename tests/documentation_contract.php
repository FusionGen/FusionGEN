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
$inventory = (string) file_get_contents($root . '/docs/reference/module-inventory.md');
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
$development = (string) file_get_contents($root . '/docs/development/local-development.md');
$v3Archive = $officialRepository . '/archive/refs/heads/fgen_v3.zip';
if (!str_contains($readme, $v3Archive) || !str_contains($installation, $v3Archive)
    || !str_contains($development, $cloneCommand)
    || ($composer['support']['source'] ?? '') !== $officialRepository
    || ($composer['support']['issues'] ?? '') !== $officialRepository . '/issues') {
    throw new RuntimeException('Installation and package metadata must use the official v3 repository and branch.');
}
foreach ([
    '# Browser installation on shared hosting, Windows and Linux',
    '### Shared hosting: upload and browser setup',
    '## 5. Windows web-server setup',
    '### Apache on Windows',
    '### IIS',
    '## 6. Linux installation',
    '### Apache on Linux',
    '### Nginx with PHP-FPM',
    'writable/install/installed.lock',
    'public/assets/modules/',
    'public/assets/themes/',
    'app/Config/connections.php',
    'app/Config/connections.key.php',
] as $expected) {
    if (!str_contains($installation, $expected)) {
        throw new RuntimeException(
            'The installation guide is missing ' . $expected . '.',
        );
    }
}
foreach ([$readme, $installation] as $operatorGuide) {
    if (preg_match('/\b(?:php\s+)?spark\s+serve\b/i', $operatorGuide)
        || str_contains($operatorGuide, '- Composer 2;')) {
        throw new RuntimeException('Normal installation must not require the development server or Composer.');
    }
    foreach (['hosting', 'browser', 'public/', 'HTTPS', 'vendor/'] as $required) {
        if (!str_contains($operatorGuide, $required)) {
            throw new RuntimeException('Browser-first installation is missing ' . $required . '.');
        }
    }
}
foreach (['CI_ENVIRONMENT = development', 'php spark serve', 'Unsupported SSL request', 'passthru()'] as $required) {
    if (!str_contains($development, $required)) {
        throw new RuntimeException('Optional local development guide is missing ' . $required . '.');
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
$documentationFiles = new AppendIterator();
$documentationFiles->append(new ArrayIterator([new SplFileInfo($root . '/README.md')]));
$documentationFiles->append($iterator);
foreach ($documentationFiles as $file) {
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

if (is_file($root . '/.github/README.md')) {
    throw new RuntimeException('Use one canonical root README rather than a second GitHub overview.');
}
if (is_dir($root . '/docs/migration')
    && (glob($root . '/docs/migration/*.md') ?: []) !== []) {
    throw new RuntimeException('Current implementation references belong in docs/reference.');
}

echo "Documentation contract passed.\n";
