<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$javascript = (string) file_get_contents($root . '/themes/default/Assets/js/analytics.js');
$template = (string) file_get_contents($root . '/themes/default/Views/parts/analytics_consent.tpl');
$site = (string) file_get_contents($root . '/app/Config/Site.php');
$admin = (string) file_get_contents($root . '/modules/admin/Controllers/SettingsAdminController.php');

foreach (['data-analytics-accept', 'data-analytics-decline', 'analyticsConsentMessage'] as $expected) {
    if (!str_contains($template, $expected)) {
        throw new RuntimeException('Analytics consent dialog is incomplete: ' . $expected);
    }
}
foreach (['fusiongen_analytics_consent', 'googletagmanager.com/gtag/js', '=== accepted', 'allow_google_signals: false'] as $expected) {
    if (!str_contains($javascript, $expected) && !str_contains((string) file_get_contents($root . '/app/FusionGen/Themes/ThemeAnalytics.php'), $expected)) {
        throw new RuntimeException('Consent-gated GA4 loading is incomplete: ' . $expected);
    }
}
foreach (['innerHTML', 'eval(', 'document.write('] as $forbidden) {
    if (str_contains($javascript, $forbidden)) {
        throw new RuntimeException('Analytics JavaScript contains an unsafe sink: ' . $forbidden);
    }
}
if (!str_contains($site, "preg_match('/^G-[A-Z0-9]{6,20}$/D'") || !str_contains($admin, 'analyticsMeasurementId')) {
    throw new RuntimeException('GA4 measurement IDs must be strictly validated.');
}

echo 'Analytics consent contract passed.' . PHP_EOL;
