<?php

declare(strict_types=1);

$script = (string) file_get_contents(__DIR__ . '/../public/assets/installer/installer.js');

foreach ([
    "const passwordStorageKey = 'fusiongen:installer:password-input'",
    'window.sessionStorage.setItem(passwordStorageKey',
    'window.sessionStorage.getItem(passwordStorageKey)',
    "field.type === 'password'",
    'passwords[field.name] = field.value',
    'field.value = passwords[field.name]',
    'clearStoredPasswords(passwordFormKey)',
] as $expected) {
    if (!str_contains($script, $expected)) {
        throw new RuntimeException('Installer password reload persistence is incomplete: ' . $expected);
    }
}
if (str_contains($script, 'window.localStorage.setItem(passwordStorageKey')) {
    throw new RuntimeException('Installer passwords must never be persisted in localStorage.');
}

echo 'Installer password memory contract passed.' . PHP_EOL;
