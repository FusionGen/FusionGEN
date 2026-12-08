<?php
declare(strict_types=1);
require __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../app/FusionGen/Rendering/FusionGenSmartySecurity.php';
require_once __DIR__ . '/../app/FusionGen/Rendering/SmartyRenderer.php';
$directory = sys_get_temp_dir() . '/fusiongen-backup-templates-' . bin2hex(random_bytes(6));
mkdir($directory, 0700);
define('WRITEPATH', sys_get_temp_dir() . DIRECTORY_SEPARATOR);
$smarty = new Smarty\Smarty();
$smarty->setCompileDir($directory);
$smarty->setTemplateDir(__DIR__ . '/../modules/admin/Views');
$smarty->enableSecurity(new FusionGen\Rendering\FusionGenSmartySecurity($smarty));
$smarty->registerFilter('pre', static fn (string $source): string => preg_replace_callback(
    '~\{lang\(\s*([\'"])([A-Za-z][A-Za-z0-9_]*)\1\s*,\s*([\'"])([A-Za-z][A-Za-z0-9_-]*)\3\s*\)\}~',
    static fn (array $m): string => "{lang key='" . $m[2] . "' file='" . $m[4] . "'}", $source,
) ?? $source);
$smarty->registerPlugin(Smarty\Smarty::PLUGIN_FUNCTION, 'lang', static fn (): string => '');
try {
    foreach (['database_backups.tpl', 'operations_index.tpl'] as $template) $smarty->createTemplate($template)->compileTemplateSource();
    $language = require __DIR__ . '/../modules/admin/Language/en/Admin.php';
    $id = str_repeat('a', 64);
    $data = [
        'baseUrl' => 'http://localhost/admin/backups', 'csrfName' => 'csrf_test_name', 'csrfHash' => 'fixture-token',
        'databaseBackupText' => $language['databaseBackups'],
        'text' => ['date' => 'Date', 'cacheSize' => 'Size', 'actions' => 'Actions', 'download' => 'Download', 'noEntries' => 'No entries'],
        'databaseBackupRows' => [['id' => $id, 'database' => '<script>unsafe</script>', 'usage' => 'CMS', 'enabled' => true,
            'interval_minutes' => 15, 'max_keep' => 7, 'last' => '—', 'next' => '—', 'count' => 0,
            'queued' => false, 'state' => [], 'backups' => []]],
    ];
    $renderer = new FusionGen\Rendering\SmartyRenderer($directory);
    $html = $renderer->render(__DIR__ . '/../modules/admin/Views', 'database_backups.tpl', $data, false);
    if (str_contains($html, 'lock_tables') || str_contains($html, 'backup-lock-')) throw new RuntimeException('Retired lock checkbox was rendered.');
    if (str_contains($html, '<script>unsafe</script>') || !str_contains($html, '&lt;script&gt;unsafe')) throw new RuntimeException('Database label was not escaped.');
    $dom = new DOMDocument(); @$dom->loadHTML($html, LIBXML_NONET);
    $xpath = new DOMXPath($dom);
    if ($xpath->query('//form//form')->length !== 0 || $xpath->query('//form')->length !== 2
        || $xpath->query('//input[@name="policies[' . $id . '][interval_minutes]" and @value="15"]')->length !== 1
        || $xpath->query('//input[@name="policies[' . $id . '][max_keep]" and @value="7"]')->length !== 1) {
        throw new RuntimeException('ACP forms lost independent intervals/retention or contain nested forms.');
    }
    $renderer->render(__DIR__ . '/../modules/admin/Views', 'operations_index.tpl', $data + [
        'section' => 'backups', 'sectionTitle' => 'Backups', 'hasMessage' => false, 'hasErrors' => false, 'backups' => [],
    ], false);
    echo "Backup ACP secure template compilation passed.\n";
} finally {
    foreach (glob($directory . '/*') ?: [] as $file) if (is_file($file)) unlink($file);
    rmdir($directory);
}
