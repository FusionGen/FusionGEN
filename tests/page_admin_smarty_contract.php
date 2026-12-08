<?php

declare(strict_types=1);

use FusionGen\Rendering\FusionGenSmartySecurity;
use Smarty\Smarty;

require __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../app/FusionGen/Rendering/FusionGenSmartySecurity.php';

$compile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'fusiongen-page-admin-' . bin2hex(random_bytes(8));
if (!mkdir($compile, 0700)) {
    throw new RuntimeException('Unable to create temporary Smarty compile directory.');
}
$smarty = new Smarty();
$smarty->setTemplateDir(__DIR__ . '/../modules/page/Views');
$smarty->setCompileDir($compile);
$smarty->setEscapeHtml(true);
$smarty->enableSecurity(new FusionGenSmartySecurity($smarty));

try {
    foreach (['new', 'edit', 'validation-error'] as $mode) {
        $selected = $mode === 'new' ? [] : ($mode === 'validation-error' ? ['2'] : [2]);
        $selectedIds = array_map('intval', $selected);
        $groups = array_map(static fn (int $id): array => [
            'id' => $id,
            'name' => '<Group ' . $id . '>',
            'selected' => in_array($id, $selectedIds, true),
        ], [1, 2, 3]);
        $smarty->assign([
            'heading' => 'Page form', 'indexUrl' => '/page/admin', 'action' => '/page/admin',
            'csrfName' => 'csrf_test_name', 'csrfHash' => '<token>',
            'page' => ['identifier' => 'example', 'visibility' => $mode === 'new' ? 'public' : 'restricted', 'access_group_ids' => $selected],
            'groups' => $groups,
            'translations' => [['locale' => 'en', 'label' => 'English', 'title' => '<Title>', 'content' => '<script>unsafe</script>']],
            'hasErrors' => $mode === 'validation-error', 'errors' => ['identifier' => '<Invalid identifier>'],
            'isEdit' => $mode !== 'new', 'deleteUrl' => '/page/admin/1/delete',
            'text' => array_fill_keys(['back', 'identifier', 'visibility', 'public', 'restricted', 'accessGroups', 'title', 'content', 'save', 'delete'], 'Label'),
        ]);
        $html = $smarty->fetch('admin_form.tpl');
        preg_match_all('~<input[^>]*name="access_group_ids\[\]"[^>]*>~', $html, $checkboxes);
        if (count($checkboxes[0]) !== 3) {
            throw new RuntimeException('Access group checkboxes are missing in ' . $mode);
        }
        foreach ($checkboxes[0] as $index => $checkbox) {
            if (str_contains($checkbox, ' checked') !== in_array($index + 1, $selectedIds, true)) {
                throw new RuntimeException('Selected access groups were lost in ' . $mode);
            }
        }
        foreach (['&lt;Group 2&gt;', '&lt;token&gt;', '&lt;Title&gt;', '&lt;script&gt;unsafe&lt;/script&gt;'] as $escaped) {
            if (!str_contains($html, $escaped)) {
                throw new RuntimeException('Page form must escape output: ' . $escaped);
            }
        }
        if ($mode === 'validation-error' && !str_contains($html, '&lt;Invalid identifier&gt;')) {
            throw new RuntimeException('Validation errors must remain visible and escaped.');
        }
    }
    if (in_array('in_array', $smarty->security_policy->allowed_modifiers, true)) {
        throw new RuntimeException('The fix must not widen the Smarty modifier allowlist.');
    }
} finally {
    foreach (glob($compile . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
        if (is_file($file)) {
            unlink($file);
        }
    }
    rmdir($compile);
}

echo 'Page admin secure Smarty contract passed (new/edit/errors, selections and escaping).' . PHP_EOL;
