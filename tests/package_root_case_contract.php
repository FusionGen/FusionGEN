<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$directories = array_map(
    static fn (string $path): string => basename($path),
    glob($root . DIRECTORY_SEPARATOR . '*', GLOB_ONLYDIR) ?: [],
);
if (
    !in_array('modules', $directories, true)
    || !in_array('themes', $directories, true)
    || in_array('Modules', $directories, true)
    || in_array('Themes', $directories, true)
) {
    throw new RuntimeException('Package roots must use the exact case-sensitive names modules and themes.');
}

$configuration = (string) file_get_contents($root . '/app/Config/FusionGen.php');
$services = (string) file_get_contents($root . '/app/Config/Services.php');
foreach (["ROOTPATH . 'modules'", "ROOTPATH . 'themes'"] as $path) {
    if (!str_contains($configuration . $services, $path)) {
        throw new RuntimeException('Runtime package discovery still uses an incorrectly cased root: ' . $path);
    }
}

echo 'Package root case contract passed.' . PHP_EOL;
