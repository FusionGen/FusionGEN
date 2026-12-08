<?php

declare(strict_types=1);

use Smarty\Smarty;

require __DIR__ . '/../vendor/autoload.php';

$compileDirectory = sys_get_temp_dir()
    . DIRECTORY_SEPARATOR
    . 'fusiongen-gm-smarty-'
    . bin2hex(random_bytes(8));
if (!mkdir($compileDirectory, 0775, true) && !is_dir($compileDirectory)) {
    throw new RuntimeException('Temporary Smarty compile directory could not be created.');
}

$smarty = new Smarty();
$smarty->setCompileDir($compileDirectory);
$templates = glob(__DIR__ . '/../modules/gm/Views/*.tpl') ?: [];

try {
    foreach ($templates as $template) {
        $smarty->setTemplateDir(dirname($template));
        $smarty->createTemplate(basename($template))->compileTemplateSource();
    }
} finally {
    foreach (glob($compileDirectory . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
        if (is_file($file)) {
            unlink($file);
        }
    }
    rmdir($compileDirectory);
}

if (count($templates) !== 4) {
    throw new RuntimeException('Expected all four native moderation templates.');
}

echo 'GM Smarty contract passed.' . PHP_EOL;
