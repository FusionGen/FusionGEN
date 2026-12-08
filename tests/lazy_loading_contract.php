<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$read = static fn (string $path): string => (string) file_get_contents(
    $root . '/' . $path,
);

$lazyTemplates = [
    'modules/character/Views/item.tpl',
    'modules/messages/Views/read.tpl',
    'modules/news/Views/index.tpl',
    'modules/news/Views/show.tpl',
    'modules/sidebox_discord/Views/sidebox.tpl',
    'modules/sidebox_spotlight/Views/fragment.tpl',
    'modules/sidebox_topvoters/Views/fragment.tpl',
    'modules/store/Views/item_card.tpl',
    'modules/ucp/Views/avatar.tpl',
    'modules/vote/Views/index.tpl',
    'themes/default/modules/news/index.tpl',
    'themes/default/modules/news/show.tpl',
];
foreach ($lazyTemplates as $template) {
    $source = $read($template);
    foreach (['loading="lazy"', 'decoding="async"'] as $attribute) {
        if (!str_contains($source, $attribute)) {
            throw new RuntimeException(
                'Deferred image loading is incomplete in ' . $template . ': ' . $attribute,
            );
        }
    }
}

$criticalTemplates = [
    'modules/auth/Views/login.tpl',
    'modules/auth/Views/password_recovery.tpl',
    'modules/register/Views/register.tpl',
    'modules/ucp/Views/navigation.tpl',
    'themes/default/Views/parts/topbar.tpl',
];
foreach ($criticalTemplates as $template) {
    if (str_contains($read($template), 'loading="lazy"')) {
        throw new RuntimeException('A critical interface image must not be lazy-loaded: ' . $template);
    }
}

echo 'Lazy image loading contract passed.' . PHP_EOL;
