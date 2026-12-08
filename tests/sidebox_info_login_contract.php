<?php

declare(strict_types=1);

$root = __DIR__ . '/..';
$sidebox = (string) file_get_contents($root . '/modules/sidebox_info_login/Sidebox.php');
$reader = (string) file_get_contents($root . '/modules/sidebox_info_login/Infrastructure/AccountInfoReader.php');
$controller = (string) file_get_contents($root . '/modules/sidebox_info_login/Controllers/SideboxInfoLoginController.php');
$shell = (string) file_get_contents($root . '/modules/sidebox_info_login/Views/sidebox.tpl');
$login = (string) file_get_contents($root . '/modules/sidebox_info_login/Views/login.tpl');
$account = (string) file_get_contents($root . '/modules/sidebox_info_login/Views/account.tpl');
$javascript = (string) file_get_contents($root . '/modules/sidebox_info_login/Assets/js/sidebox.js');
$manifest = json_decode((string) file_get_contents($root . '/modules/sidebox_info_login/manifest.json'), true, 512, JSON_THROW_ON_ERROR);

foreach (['implements SideboxProvider', "site_url('sidebox_info_login/content')", "site_url('login')", "site_url('logout')", "site_url('login/captcha')", "site_url('ucp')", 'csrf_token()', 'module_service', "'sidebox.tpl'"] as $expected) {
    if (!str_contains($sidebox, $expected)) {
        throw new RuntimeException('Native account sidebox is missing required auth integration: ' . $expected);
    }
}
foreach (['implements AutoRouteController', 'validateData(', 'canViewPlacement(', "'info_login'", 'no-store'] as $expected) {
    if (!str_contains($controller, $expected)) {
        throw new RuntimeException('Account sidebox endpoint is incomplete: ' . $expected);
    }
}
foreach (['data-sidebox-info-login', 'data-content-url'] as $expected) {
    if (!str_contains($shell, $expected)) {
        throw new RuntimeException('Account sidebox loading shell is incomplete: ' . $expected);
    }
}
foreach (['remember', 'fusion_captcha', 'recaptcha_v2', 'recaptcha_v3', 'turnstile', 'passwordMaximumLength'] as $expected) {
    if (!str_contains($login . $sidebox, $expected)) {
        throw new RuntimeException('Account sidebox login form is incomplete: ' . $expected);
    }
}
if (!str_contains($account, '$accountUrl')) {
    throw new RuntimeException('Signed-in account sidebox lost its user-panel link.');
}
foreach (['fetch(', 'DOMParser', 'replaceChildren', 'grecaptcha.render', 'turnstile.render', 'FusionCaptcha'] as $expected) {
    if (!str_contains($javascript, $expected)) {
        throw new RuntimeException('Account sidebox JavaScript is incomplete: ' . $expected);
    }
}
foreach (['innerHTML', 'insertAdjacentHTML', 'eval('] as $forbidden) {
    if (str_contains($javascript, $forbidden)) {
        throw new RuntimeException('Account sidebox JavaScript contains an unsafe sink: ' . $forbidden);
    }
}
if (preg_match('/\$site->useCaptcha\s+&& \$limiter->attempts\(/', $sidebox) !== 1) {
    throw new RuntimeException('The account sidebox must respect the global CAPTCHA switch.');
}
foreach (["->table('account_data')", "->select('*')", "EmulatorRegistry::for(\$realm->emulator)->query('account_by_id')", 'instanceof BaseResult', 'FILTER_VALIDATE_IP'] as $expected) {
    if (!str_contains($reader, $expected)) {
        throw new RuntimeException('Account sidebox must use the CMS and the concrete emulator account query.');
    }
}
$keys = null;
foreach (['en', 'fr', 'es', 'ro', 'de'] as $locale) {
    $language = require $root . '/modules/sidebox_info_login/Language/' . $locale . '/SideboxInfoLogin.php';
    if (!is_array($language) || in_array('', $language, true)) {
        throw new RuntimeException('Account sidebox language is incomplete: ' . $locale);
    }
    if ($keys !== null && array_keys($language) !== $keys) {
        throw new RuntimeException('Account sidebox language keys differ: ' . $locale);
    }
    $keys = array_keys($language);
}
if (($manifest['permissions']['view']['default'] ?? null) !== true) {
    throw new RuntimeException('Account sidebox must preserve its public view permission.');
}
foreach ([
    '/application/modules/sidebox_info_login/controllers/Info_login.php',
    '/application/modules/sidebox_info_login/views/login.tpl',
    '/application/modules/sidebox_info_login/views/info.tpl',
    '/application/language/english/sidebox_info.php',
] as $legacy) {
    if (file_exists($root . $legacy)) {
        throw new RuntimeException('Legacy account sidebox artefact still exists: ' . $legacy);
    }
}

echo "Account sidebox contract passed.\n";
