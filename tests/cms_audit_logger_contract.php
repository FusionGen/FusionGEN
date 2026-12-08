<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$logger = (string) file_get_contents($root . '/app/FusionGen/Audit/CmsAuditLogger.php');
$filter = (string) file_get_contents($root . '/app/Filters/MutationAuditFilter.php');
$filters = (string) file_get_contents($root . '/app/Config/Filters.php');
$services = (string) file_get_contents($root . '/app/Config/Services.php');

foreach ([
    "table('logs')->insert",
    'JSON_THROW_ON_ERROR',
    'SENSITIVE_KEY_PATTERN',
    'FILTER_VALIDATE_IP',
    'STATUS_FAILED',
    'STATUS_SUCCEED',
] as $expected) {
    if (!str_contains($logger, $expected)) {
        throw new RuntimeException('The native CMS audit logger is incomplete: ' . $expected);
    }
}

foreach (['http_mutation', 'status_code', "service('identity')", "service('cmsAuditLogger')"] as $expected) {
    if (!str_contains($filter, $expected)) {
        throw new RuntimeException('The protected mutation audit filter is incomplete: ' . $expected);
    }
}
if (!str_contains($filters, "'audit' => MutationAuditFilter::class")) {
    throw new RuntimeException('The native mutation audit filter alias is missing.');
}
if (!str_contains($services, 'public static function cmsAuditLogger')) {
    throw new RuntimeException('The native CMS audit service is missing.');
}

echo 'CMS audit logger contract passed.' . PHP_EOL;
