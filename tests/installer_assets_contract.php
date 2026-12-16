<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$controller = (string) file_get_contents($root . '/app/Controllers/InstallerController.php');

if (is_dir($root . '/install/assets')) {
    throw new RuntimeException('Unused legacy installer assets must not be distributed.');
}

foreach ([
    'assets/vendor/bootstrap/5.3.8/css/bootstrap.min.css',
    'assets/vendor/bootstrap/5.3.8/js/bootstrap.bundle.min.js',
    'assets/installer/installer.css',
    'assets/installer/installer.js',
    'assets/installer/upgrade.js',
] as $asset) {
    if (!is_file($root . '/public/' . $asset) || !str_contains($controller, $asset)) {
        throw new RuntimeException('Missing native installer asset or controller reference: ' . $asset);
    }
}

foreach (['install/SQL/database.sql', 'app/Views/install/header.tpl', 'app/Views/install/_footer.tpl'] as $required) {
    if (!is_file($root . '/' . $required)) {
        throw new RuntimeException('Required installer resource must be retained: ' . $required);
    }
}

echo "Native installer asset distribution contract passed.\n";
