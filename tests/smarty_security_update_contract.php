<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';
$check = static function (bool $ok, string $message): void { if (!$ok) throw new RuntimeException($message); };
$check(version_compare(Smarty\Smarty::SMARTY_VERSION, '5.9.1', '>='), 'Smarty security fixes require at least 5.9.1.');
$lock = json_decode(file_get_contents(__DIR__ . '/../composer.lock'), true, flags: JSON_THROW_ON_ERROR);
$lockedSmarty = array_values(array_filter($lock['packages'], static fn ($package) => $package['name'] === 'smarty/smarty'))[0];
$check(ltrim($lockedSmarty['version'], 'v') === Smarty\Smarty::SMARTY_VERSION, 'Bundled Smarty and lock file differ.');
$check(Composer\InstalledVersions::getPrettyVersion('smarty/smarty') === $lockedSmarty['version'], 'Composer runtime metadata differs from lock file.');

$directory = sys_get_temp_dir() . '/fg-smarty-security-' . bin2hex(random_bytes(6));
mkdir($directory, 0700);
try {
    mkdir($directory . '/compile', 0700);
    mkdir($directory . '/cache', 0700);
    $smarty = new Smarty\Smarty();
    $smarty->setCompileDir($directory . '/compile');
    $smarty->enableSecurity();
    $attribute = 'fixture" autofocus onfocus="fixture';
    $smarty->assign('attribute', $attribute);
    $output = $smarty->fetch('string:{html_options name=$attribute id=$attribute class=$attribute options=["one" => "First"]}');
    $document = new DOMDocument();
    $document->loadHTML($output, LIBXML_NOERROR | LIBXML_NOWARNING);
    $select = $document->getElementsByTagName('select')->item(0);
    $check($select !== null && !$select->hasAttribute('autofocus') && !$select->hasAttribute('onfocus'), 'HTML options attributes permit injected markup.');
    foreach (['name', 'id', 'class'] as $name) {
        $check(str_starts_with($select->getAttribute($name), $attribute), 'Escaped HTML options attribute lost its original data.');
    }

    // Harmless PHP marker in assigned data must stay literal, including the inheritance/cache path.
    file_put_contents($directory . '/base.tpl', '{block name=body}{/block}');
    file_put_contents($directory . '/child.tpl', '{extends file="base.tpl"}{block name=body}{$value}{/block}');
    $payload = "/*%%SmartyNocache:%%*/<?php \$GLOBALS['fgSmartyCacheProbe'] = true; ?>/*/%%SmartyNocache:%%*/<script language=php'>literal</script>";
    for ($pass = 0; $pass < 2; $pass++) {
        $cached = new Smarty\Smarty();
        $cached->setTemplateDir($directory);
        $cached->setCompileDir($directory . '/compile');
        $cached->setCacheDir($directory . '/cache');
        $cached->setCaching(Smarty\Smarty::CACHING_LIFETIME_CURRENT);
        $cached->enableSecurity();
        $cached->assign('value', $payload);
        if ($pass === 1) $check($cached->isCached('child.tpl'), 'Regression fixture must actually exercise an existing cache file.');
        $check($cached->fetch('child.tpl') === $payload && !isset($GLOBALS['fgSmartyCacheProbe']), 'Assigned cache data must not execute as PHP.');
    }
    echo "Smarty security update contract passed: package consistency, HTML attribute escaping and literal cached inheritance output.\n";
} finally {
    // Only this test's newly created, fixed-prefix temporary directory.
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($files as $file) {
        if ($file->isDir()) rmdir($file->getPathname()); else unlink($file->getPathname());
    }
    rmdir($directory);
}
