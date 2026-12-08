<?php

declare(strict_types=1);

use FusionGen\Validation\InternalPathRules;

$root = dirname(__DIR__);
$renderer = (string) file_get_contents($root . '/app/FusionGen/Themes/ThemePageRenderer.php');
$reminder = (string) file_get_contents($root . '/app/FusionGen/Themes/ThemeVoteReminder.php');
$rules = (string) file_get_contents($root . '/app/FusionGen/Validation/InternalPathRules.php');
$layout = (string) file_get_contents($root . '/themes/default/Views/layout.tpl');
$breadcrumbs = (string) file_get_contents($root . '/themes/default/Views/parts/breadcrumbs.tpl');
$dialog = (string) file_get_contents($root . '/themes/default/Views/parts/vote_reminder.tpl');
$javascript = (string) file_get_contents($root . '/themes/default/Assets/js/main.js');
$settings = (string) file_get_contents($root . '/modules/admin/Controllers/SettingsAdminController.php');
$validation = (string) file_get_contents($root . '/app/Config/Validation.php');
require_once $root . '/app/FusionGen/Validation/InternalPathRules.php';

foreach ([
    'breadcrumbs(',
    'activeNavigationItem(',
    'safeBreadcrumbPath(',
    'sameBreadcrumbLabel(',
    'isCurrentBreadcrumbUrl(',
    "lang('Theme.home')",
] as $expected) {
    if (!str_contains($renderer, $expected)) {
        throw new RuntimeException('Native breadcrumb generation is incomplete: ' . $expected);
    }
}
if (preg_match('/if \(\$currentPath === \'\'\) \{\R\s+return \[\];/', $renderer) !== 1) {
    throw new RuntimeException('The homepage must not render a breadcrumb trail.');
}
foreach (['aria-label', 'aria-current="page"', '$breadcrumb.current'] as $expected) {
    if (!str_contains($breadcrumbs, $expected)) {
        throw new RuntimeException('Accessible breadcrumb markup is incomplete: ' . $expected);
    }
}
foreach ([
    'httponly',
    "'samesite' => 'Lax'",
    'reminderInterval',
    'InternalPathRules::isInternalPublicImage',
] as $expected) {
    if (!str_contains($reminder, $expected)) {
        throw new RuntimeException('Secure vote reminder state is incomplete: ' . $expected);
    }
}
foreach (['role="dialog"', 'aria-modal="true"', 'data-vote-reminder-dismiss', '$voteReminder.imageUrl'] as $expected) {
    if (!str_contains($dialog, $expected)) {
        throw new RuntimeException('Accessible vote reminder markup is incomplete: ' . $expected);
    }
}
foreach (['event.target === voteReminder', "event.key === 'Escape'", 'dialog.focus'] as $expected) {
    if (!str_contains($javascript, $expected)) {
        throw new RuntimeException('Vote reminder interaction is incomplete: ' . $expected);
    }
}
if (str_contains($javascript, 'innerHTML')) {
    throw new RuntimeException('Vote reminder JavaScript contains an unsafe HTML sink.');
}
if (!str_contains($settings, "'vote_reminder_image' => 'permit_empty|max_length[2048]|internalPublicImage'")) {
    throw new RuntimeException('Vote reminder images must use CI4 internal-path validation.');
}
if (!str_contains($validation, 'InternalPathRules::class')) {
    throw new RuntimeException('The internal public image rule is not registered with CI4 validation.');
}
if (!str_contains($rules, 'avif|gif|jpe?g|png|webp') || str_contains($reminder, 'http://')) {
    throw new RuntimeException('Vote reminder images must remain same-origin and image-only.');
}
foreach (['/uploads/vote.png', '/assets/images/banner.WEBP'] as $validImage) {
    if (!InternalPathRules::isInternalPublicImage($validImage)) {
        throw new RuntimeException('A safe internal vote reminder image was rejected: ' . $validImage);
    }
}
foreach ([
    'https://tracker.example/vote.png',
    '//tracker.example/vote.png',
    '/../secret.png',
    '/uploads/payload.svg',
] as $invalidImage) {
    if (InternalPathRules::isInternalPublicImage($invalidImage)) {
        throw new RuntimeException('An unsafe vote reminder image was accepted: ' . $invalidImage);
    }
}
if (
    !str_contains($layout, "{include file='parts/breadcrumbs.tpl'}")
    || !str_contains($layout, '{if $breadcrumbs}')
    || !str_contains($layout, '$voteReminder.show')
) {
    throw new RuntimeException('Theme layout does not expose breadcrumbs and the vote reminder.');
}
foreach (['en', 'fr', 'es', 'ro', 'de'] as $locale) {
    $phrases = require $root . '/app/Language/' . $locale . '/FusionGenValidation.php';
    if (!is_string($phrases['internalPublicImage'] ?? null)) {
        throw new RuntimeException('Internal image validation translation is missing: ' . $locale);
    }
}

echo 'Theme breadcrumb and vote reminder contract passed.' . PHP_EOL;
