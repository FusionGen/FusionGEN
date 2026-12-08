<?php

declare(strict_types=1);

$filter = (string) file_get_contents(__DIR__ . '/../app/Filters/LocaleFilter.php');
$module = __DIR__ . '/../modules/sidebox_language_picker';
$controller = (string) file_get_contents($module . '/Controllers/SideboxLanguagePickerController.php');
$template = (string) file_get_contents($module . '/Views/form.tpl');
$preferences = (string) file_get_contents($module . '/Infrastructure/LocalePreferenceWriter.php');
$picker = (string) file_get_contents(__DIR__ . '/../modules/sidebox_language_picker/Sidebox.php');
$profileRepository = (string) file_get_contents(__DIR__ . '/../app/FusionGen/Authentication/CmsAccountProfileRepository.php');
$ucpRepository = (string) file_get_contents(__DIR__ . '/../modules/ucp/Infrastructure/UcpAccountRepository.php');
$pageController = (string) file_get_contents(__DIR__ . '/../modules/page/Controllers/PageAdminController.php');
$pageTemplate = (string) file_get_contents(__DIR__ . '/../modules/page/Views/admin_form.tpl');

foreach (['fusiongen_locale', 'supportedLocales', 'setLocale('] as $expected) {
    if (!str_contains($filter, $expected)) {
        throw new RuntimeException('Locale filter must apply only a supported stored locale: ' . $expected);
    }
}
foreach (['implements AutoRouteController', 'getIndex', 'postSetLocale', 'validateData(', 'in_list[', 'safeReturnPath(', "lang('SideboxLanguagePicker."] as $expected) {
    if (!str_contains($controller, $expected)) {
        throw new RuntimeException('Locale selector must use CI4 validation and translated safe output: ' . $expected);
    }
}
foreach (['{$csrfName}', '{$csrfHash}', "{lang('save', 'sidebox_language_picker')}", '{$locale}'] as $expected) {
    if (!str_contains($template, $expected)) {
        throw new RuntimeException('Locale Smarty form is missing translated or CSRF data: ' . $expected);
    }
}
$layout = (string) file_get_contents(__DIR__ . '/../themes/default/Views/layout.tpl');
if (str_contains($template, '<h1') || !str_contains($layout, 'id="page-title"')) {
    throw new RuntimeException('Locale selector must use the central theme page title.');
}
foreach (['account_data', 'CMS_LANGUAGE', 'updateLocale(', 'fusiongen_locale'] as $expected) {
    if (!str_contains($preferences, $expected)) {
        throw new RuntimeException('Locale preference persistence is incomplete: ' . $expected);
    }
}
foreach ([$preferences, $profileRepository, $ucpRepository] as $source) {
    if (
        !str_contains($source, "'de' => 'german'")
        && !str_contains($source, "'german', 'deutsch', 'de' => 'de'")
    ) {
        throw new RuntimeException('German locale persistence must round-trip through the CMS profile.');
    }
}
foreach (['implements SideboxProvider', "site_url('sidebox_language_picker/set-locale')", "lang('SideboxLanguagePicker.language."] as $expected) {
    if (!str_contains($picker, $expected)) {
        throw new RuntimeException('Language picker sidebox must use its module-owned locale endpoint: ' . $expected);
    }
}
if (is_file(__DIR__ . '/../modules/locale/manifest.json')) {
    throw new RuntimeException('Language selection must not retain the redundant locale module.');
}
foreach (['en', 'fr', 'es', 'ro', 'de'] as $locale) {
    $phrases = require $module . '/Language/' . $locale . '/SideboxLanguagePicker.php';
    foreach (['heading', 'save', 'language', 'permissionView'] as $key) {
        if (!array_key_exists($key, $phrases)) {
            throw new RuntimeException('Language picker phrase is missing: ' . $locale . '.' . $key);
        }
    }
}
foreach (["lang('Page.", 'private function text('] as $expected) {
    if (!str_contains($pageController, $expected)) {
        throw new RuntimeException('Page administration text must come from module language files: ' . $expected);
    }
}
foreach (['{$text.back}', '{$text.identifier}', '{$text.save}', '{$text.delete}'] as $expected) {
    if (!str_contains($pageTemplate, $expected)) {
        throw new RuntimeException('Page Smarty form must not hardcode visible text: ' . $expected);
    }
}

echo "Locale and Page language contract passed.\n";
