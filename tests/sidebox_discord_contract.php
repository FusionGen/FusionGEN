<?php

declare(strict_types=1);

use Modules\SideboxDiscord\Infrastructure\DiscordConfiguration;

$root = dirname(__DIR__);
$module = $root . '/modules/sidebox_discord';
$required = [
    'manifest.json',
    'Sidebox.php',
    'Config/Configuration.php',
    'Config/Discord.php',
    'Infrastructure/DiscordConfiguration.php',
    'Views/sidebox.tpl',
    'Assets/css/sidebox.css',
];
foreach ($required as $file) {
    if (!is_file($module . '/' . $file)) {
        throw new RuntimeException('Discord sidebox file is missing: ' . $file);
    }
}

$manifest = json_decode(
    (string) file_get_contents($module . '/manifest.json'),
    true,
    512,
    JSON_THROW_ON_ERROR,
);
if (
    !is_array($manifest)
    || ($manifest['permissions']['view']['default'] ?? null) !== true
    || isset($manifest['roles'])
) {
    throw new RuntimeException('Discord sidebox manifest ACL metadata is invalid.');
}
foreach (['enabled', 'config', 'routeProvider'] as $forbidden) {
    if (array_key_exists($forbidden, $manifest)) {
        throw new RuntimeException('Discord sidebox manifest leaks runtime configuration.');
    }
}

$fields = require $module . '/Config/Configuration.php';
if (
    array_keys($fields) !== ['style', 'server_id', 'invite_link']
    || ($fields['style']['min'] ?? null) !== 0
    || ($fields['style']['max'] ?? null) !== 4
) {
    throw new RuntimeException('Discord sidebox configuration metadata is incomplete.');
}
foreach ($fields as $field) {
    if (($field['file'] ?? null) !== 'Config/Discord.php') {
        throw new RuntimeException('Discord values must stay in the operator-owned module config.');
    }
}

require_once $module . '/Infrastructure/DiscordConfiguration.php';

/** @param array<string, mixed> $values */
$configuration = static function (array $values) use ($root): DiscordConfiguration {
    $path = tempnam($root . '/writable/cache', 'discord-contract-');
    if ($path === false) {
        throw new RuntimeException('Temporary Discord configuration could not be created.');
    }

    $export = var_export($values, true);
    file_put_contents($path, "<?php\nreturn {$export};\n", LOCK_EX);
    try {
        return DiscordConfiguration::load($path);
    } finally {
        unlink($path);
    }
};

$banner = $configuration([
    'style' => 4,
    'server_id' => '1116706973828775976',
    'invite_link' => 'https://discord.gg/tnWTkZ7akZ',
]);
if (
    !$banner->configured()
    || !$banner->hasInvite()
    || $banner->widgetUrl()
        !== 'https://discord.com/api/guilds/1116706973828775976/widget.png?style=banner4'
) {
    throw new RuntimeException('Discord banner configuration was not normalized correctly.');
}

$widget = $configuration([
    'style' => 0,
    'server_id' => 1116706973828775976,
    'invite_link' => 'https://discord.com/invite/tnWTkZ7akZ',
]);
if (
    $widget->widgetUrl()
        !== 'https://discord.com/widget?id=1116706973828775976&theme=dark'
    || !$widget->hasInvite()
) {
    throw new RuntimeException('Discord full-widget configuration was not normalized correctly.');
}

$invalidLinks = [
    'http://discord.gg/example',
    'https://example.org/invite/example',
    'https://discord.gg/example?tracking=yes',
    'https://user:pass@discord.gg/example',
    'https://discord.com.example.org/invite/example',
];
foreach ($invalidLinks as $inviteLink) {
    $invalid = $configuration([
        'style' => 2,
        'server_id' => '1116706973828775976',
        'invite_link' => $inviteLink,
    ]);
    if ($invalid->hasInvite()) {
        throw new RuntimeException('Unsafe Discord invitation URL was accepted: ' . $inviteLink);
    }
}

foreach (['', '0', '123', '1116706973828775976x', '-1116706973828775976'] as $serverId) {
    $invalid = $configuration([
        'style' => 8,
        'server_id' => $serverId,
        'invite_link' => '',
    ]);
    if ($invalid->configured() || $invalid->widgetUrl() !== '') {
        throw new RuntimeException('Invalid Discord server ID was accepted.');
    }
    if ($invalid->style !== 4) {
        throw new RuntimeException('Discord display style must remain bounded.');
    }
}

$sidebox = (string) file_get_contents($module . '/Sidebox.php');
foreach (['addFrameSrc', 'addImageSrc', "'https://discord.com'", 'DiscordConfiguration::load'] as $expected) {
    if (!str_contains($sidebox, $expected)) {
        throw new RuntimeException('Discord sidebox security integration is missing: ' . $expected);
    }
}
if (str_contains($sidebox, 'curl') || str_contains($sidebox, 'file_get_contents($configuration->widgetUrl')) {
    throw new RuntimeException('Discord sidebox must not block the page response on an external request.');
}

$template = (string) file_get_contents($module . '/Views/sidebox.tpl');
foreach (['loading="lazy"', 'referrerpolicy="no-referrer"', 'sandbox="', 'noopener noreferrer external'] as $expected) {
    if (!str_contains($template, $expected)) {
        throw new RuntimeException('Discord widget hardening is missing: ' . $expected);
    }
}
foreach (['<script', 'onload=', 'onclick=', 'nofilter'] as $forbidden) {
    if (stripos($template, $forbidden) !== false) {
        throw new RuntimeException('Discord Smarty contains unsafe inline behavior: ' . $forbidden);
    }
}

$css = (string) file_get_contents($module . '/Assets/css/sidebox.css');
foreach (['.widget-discord', '.widget-discord img', 'max-width: 100%'] as $expected) {
    if (!str_contains($css, $expected)) {
        throw new RuntimeException('Discord widget style compatibility is missing: ' . $expected);
    }
}

$keys = null;
foreach (['en', 'fr', 'es', 'ro', 'de'] as $locale) {
    $language = require $module . '/Language/' . $locale . '/SideboxDiscord.php';
    if (!is_array($language) || in_array('', $language, true)) {
        throw new RuntimeException('Discord language is incomplete: ' . $locale);
    }
    $localeKeys = array_keys($language);
    if ($keys !== null && $keys !== $localeKeys) {
        throw new RuntimeException('Discord language keys differ for locale: ' . $locale);
    }
    $keys = $localeKeys;
}

$legacy = ['MX_Controller', '$this->load->', 'application/modules'];
foreach ($required as $file) {
    $contents = (string) file_get_contents($module . '/' . $file);
    foreach ($legacy as $forbidden) {
        if (str_contains($contents, $forbidden)) {
            throw new RuntimeException('Discord module contains legacy syntax: ' . $forbidden);
        }
    }
    if (preg_match('/(?<![A-Za-z0-9_])array\s*\(/', $contents) === 1) {
        throw new RuntimeException('Discord module contains legacy array syntax.');
    }
}

echo "Discord sidebox contract passed.\n";
