<?php

declare(strict_types=1);

$commands = [
    'ModulesReconcile.php' => 'modules:reconcile',
    'ModulesEnable.php' => 'modules:enable',
    'ModulesDisable.php' => 'modules:disable',
];

foreach ($commands as $file => $name) {
    $source = (string) file_get_contents(__DIR__ . '/../app/Commands/' . $file);
    if (!str_contains($source, "protected \$name = '" . $name . "'")) {
        throw new RuntimeException('Missing native CI4 Spark command ' . $name . '.');
    }
}

$enable = (string) file_get_contents(__DIR__ . '/../app/Commands/ModulesEnable.php');
if (!str_contains($enable, "service('moduleManager')->enable") || !str_contains($enable, 'Assets:')) {
    throw new RuntimeException('Module enabling must delegate to the registry-backed manager and report asset sync.');
}

$disable = (string) file_get_contents(__DIR__ . '/../app/Commands/ModulesDisable.php');
if (!str_contains($disable, "service('moduleManager')->disable")) {
    throw new RuntimeException('Module disabling must delegate to the registry-backed manager.');
}

echo "Module commands contract passed.\n";
