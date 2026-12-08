<?php

declare(strict_types=1);

use Smarty\Smarty;
use FusionGen\Rendering\FusionGenSmartySecurity;

require __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../app/FusionGen/Rendering/FusionGenSmartySecurity.php';

$root = dirname(__DIR__);
$compileDirectory = sys_get_temp_dir()
    . DIRECTORY_SEPARATOR
    . 'fusiongen-admin-smarty-'
    . bin2hex(random_bytes(8));
if (!mkdir($compileDirectory, 0775, true) && !is_dir($compileDirectory)) {
    throw new RuntimeException('Temporary Smarty compile directory could not be created.');
}

$smarty = new Smarty();
$smarty->setCompileDir($compileDirectory);
$smarty->enableSecurity(new FusionGenSmartySecurity($smarty));
$smarty->registerFilter('pre', static function (string $source): string {
    return preg_replace_callback(
        '~\{lang\(\s*([\'"])([A-Za-z][A-Za-z0-9_]*)\1\s*,\s*([\'"])([A-Za-z][A-Za-z0-9_-]*)\3\s*\)\}~',
        static fn (array $match): string => "{lang key='" . $match[2] . "' file='" . $match[4] . "'}",
        $source,
    ) ?? $source;
});
$smarty->registerPlugin(
    Smarty::PLUGIN_FUNCTION,
    'lang',
    static fn (): string => '',
);
$smarty->registerPlugin(
    Smarty::PLUGIN_FUNCTION,
    'page_content',
    static fn (): string => '',
);

$templates = array_values(array_filter(
    glob($root . '/themes/admin/Views/*.tpl') ?: [],
    static fn (string $view): bool => basename($view) === 'layout.tpl',
));
$templates = [
    ...$templates,
    ...array_values(array_filter(
        glob($root . '/modules/admin/Views/*.tpl') ?: [],
        static fn (string $view): bool => basename($view) !== 'layout.tpl',
    )),
    ...(glob($root . '/modules/admin/Views/Partials/*.tpl') ?: []),
    ...(glob($root . '/modules/*/Views/admin*.tpl') ?: []),
];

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

if (count($templates) < 21) {
    throw new RuntimeException('Expected the shared layout and all native admin templates.');
}

echo 'Admin Smarty contract passed.' . PHP_EOL;
