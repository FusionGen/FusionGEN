<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$locales = ['en', 'fr', 'es', 'ro', 'de'];
$load = static function (string $path): array {
    $source = file_get_contents($path);
    if (
        !is_string($source)
        || !str_contains($source, '$lang[')
        || !preg_match('/return\s+\$lang\s*;/', $source)
    ) {
        throw new RuntimeException('Language file must use $lang assignments and return $lang: ' . $path);
    }

    $phrases = require $path;
    if (!is_array($phrases)) {
        throw new RuntimeException('Language file does not return an array: ' . $path);
    }

    return $phrases;
};
$check = static function (string $languageRoot) use ($locales, $load): void {
    $english = $languageRoot . '/en';
    if (!is_dir($english)) {
        return;
    }

    foreach (glob($english . '/*.php') ?: [] as $source) {
        $name = basename($source);
        $base = $load($source);
        foreach ($locales as $locale) {
            $target = $languageRoot . '/' . $locale . '/' . $name;
            if (!is_file($target)) {
                throw new RuntimeException('Language file is missing: ' . $target);
            }

            $translated = $load($target);
            $missing = array_diff_key($base, $translated);
            $extra = array_diff_key($translated, $base);
            if ($missing !== [] || $extra !== []) {
                throw new RuntimeException(sprintf(
                    'Language keys differ in %s (missing: %s; extra: %s).',
                    $target,
                    implode(', ', array_keys($missing)),
                    implode(', ', array_keys($extra)),
                ));
            }
        }
    }
};

$check($root . '/app/Language');
foreach (glob($root . '/modules/*/Language') ?: [] as $languageRoot) {
    $check($languageRoot);
}
foreach (glob($root . '/themes/*/Language') ?: [] as $languageRoot) {
    $check($languageRoot);
}

echo 'Language catalogue parity contract passed.' . PHP_EOL;
